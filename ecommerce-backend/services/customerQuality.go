package services

import (
	"errors"

	//"ecommerce-backend/config"
	"ecommerce-backend/models"

	"gorm.io/gorm"
)

type CustomerQualityDetail struct {
	Factor   string  `json:"factor"`
	Value    float64 `json:"value"`
	Weight   float64 `json:"weight"`
	CFExpert float64 `json:"cf_expert"`
}

type CustomerQualityResult struct {
	CF      float64                 `json:"cf"`
	Details []CustomerQualityDetail `json:"details"`
}

func getCustomerQualityWeights() (map[string]float64, error) {
	w, err := GetWeightsMap("customer_quality")

	if err != nil || len(w) == 0 {
		w = defaultEligibilityWeights()
	}

	required := []string{
		"warna",
		"tekstur",
		"aroma",
		"ukuran",
		"kerusakan",
		"umur_simpan",
	}

	for _, factor := range required {
		if _, ok := w[factor]; !ok {
			return nil, errors.New(
				"bobot customer quality belum lengkap: " + factor,
			)
		}
	}

	return w, nil
}

func CalculateCustomerQualityCF(
	db *gorm.DB,
	productID uint,
) (*CustomerQualityResult, error) {

	var rows []models.ProductCustomerQuality

	if err := db.
		Where("product_id = ?", productID).
		Find(&rows).Error; err != nil {
		return nil, err
	}

	// Belum ada penilaian customer
	if len(rows) == 0 {
		return nil, gorm.ErrRecordNotFound
	}

	w, err := getCustomerQualityWeights()
	if err != nil {
		return nil, err
	}

	var totalWarna float64
	var totalTekstur float64
	var totalAroma float64
	var totalUkuran float64
	var totalKerusakan float64
	var totalUmur float64

	for _, row := range rows {
		totalWarna += clamp(row.Warna, 0, 1)
		totalTekstur += clamp(row.Tekstur, 0, 1)
		totalAroma += clamp(row.Aroma, 0, 1)
		totalUkuran += clamp(row.Ukuran, 0, 1)
		totalKerusakan += clamp(row.Kerusakan, 0, 1)
		totalUmur += clamp(row.UmurSimpan, 0, 1)
	}

	count := float64(len(rows))

	warna := round2(totalWarna / count)
	tekstur := round2(totalTekstur / count)
	aroma := round2(totalAroma / count)
	ukuran := round2(totalUkuran / count)
	kerusakan := round2(totalKerusakan / count)
	umur := round2(totalUmur / count)

	factors := []Factor{
		{
			Value:  warna,
			Weight: w["warna"],
		},
		{
			Value:  tekstur,
			Weight: w["tekstur"],
		},
		{
			Value:  aroma,
			Weight: w["aroma"],
		},
		{
			Value:  ukuran,
			Weight: w["ukuran"],
		},
		{
			Value:  kerusakan,
			Weight: w["kerusakan"],
		},
		{
			Value:  umur,
			Weight: w["umur_simpan"],
		},
	}

	cf := CombineCF(factors)

	details := []CustomerQualityDetail{
		{
			Factor:   "warna",
			Value:    warna,
			Weight:   w["warna"],
			CFExpert: round2(warna * w["warna"]),
		},
		{
			Factor:   "tekstur",
			Value:    tekstur,
			Weight:   w["tekstur"],
			CFExpert: round2(tekstur * w["tekstur"]),
		},
		{
			Factor:   "aroma",
			Value:    aroma,
			Weight:   w["aroma"],
			CFExpert: round2(aroma * w["aroma"]),
		},
		{
			Factor:   "ukuran",
			Value:    ukuran,
			Weight:   w["ukuran"],
			CFExpert: round2(ukuran * w["ukuran"]),
		},
		{
			Factor:   "kerusakan",
			Value:    kerusakan,
			Weight:   w["kerusakan"],
			CFExpert: round2(kerusakan * w["kerusakan"]),
		},
		{
			Factor:   "umur_simpan",
			Value:    umur,
			Weight:   w["umur_simpan"],
			CFExpert: round2(umur * w["umur_simpan"]),
		},
	}

	return &CustomerQualityResult{
		CF:      cf,
		Details: details,
	}, nil
}

type FinalProductCFResult struct {
	CFPetani     float64                `json:"cf_petani"`
	CFPelanggan  float64                `json:"cf_pelanggan"`
	CFFinal      float64                `json:"cf_final"`
	Kategori     string                 `json:"kategori"`
	CustomerData *CustomerQualityResult `json:"customer_data,omitempty"`
}

func CalculateFinalProductCF(
	db *gorm.DB,
	productID uint,
) (*FinalProductCFResult, error) {

	farmerResult, err := CalculateEligibilityCFWithDB(db, productID)
	if err != nil {
		return nil, err
	}

	customerResult, err := CalculateCustomerQualityCF(db, productID)

	// Belum ada customer
	if errors.Is(err, gorm.ErrRecordNotFound) {
		return &FinalProductCFResult{
			CFPetani:    farmerResult.CF,
			CFPelanggan: 0,
			CFFinal:     farmerResult.CF,
			Kategori:    EligibilityCategory(farmerResult.CF),
		}, nil
	}

	if err != nil {
		return nil, err
	}

	// Aturan project:
	// CF Final = CF Petani × CF Pelanggan
	finalCF := round2(
		farmerResult.CF * customerResult.CF,
	)

	return &FinalProductCFResult{
		CFPetani:     farmerResult.CF,
		CFPelanggan:  customerResult.CF,
		CFFinal:      finalCF,
		Kategori:     EligibilityCategory(finalCF),
		CustomerData: customerResult,
	}, nil
}

func RecalculateProductFinalCF(
	tx *gorm.DB,
	productID uint,
) (*FinalProductCFResult, error) {

	result, err := CalculateFinalProductCF(tx, productID)
	if err != nil {
		return nil, err
	}

	var existing models.ProductEligibility

	err = tx.
		Where("product_id = ?", productID).
		First(&existing).Error

	if errors.Is(err, gorm.ErrRecordNotFound) {

		// Belum ada data eligibility → buat baru
		eligibility := models.ProductEligibility{
			ProductID: productID,
			CF:        result.CFFinal,
			Kategori:  result.Kategori,
		}

		if err := tx.Create(&eligibility).Error; err != nil {
			return nil, err
		}

	} else if err != nil {

		return nil, err

	} else {

		// Sudah ada → update
		existing.CF = result.CFFinal
		existing.Kategori = result.Kategori

		if err := tx.Save(&existing).Error; err != nil {
			return nil, err
		}
	}

	return result, nil
}