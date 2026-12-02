package services

import (
	"errors"
	"fmt"
	"net/http"

	"ecommerce-backend/config"
	"ecommerce-backend/models"

	"gorm.io/gorm"
)

type EligibilityDetail struct {
	Factor   string  `json:"factor"`
	Value    float64 `json:"value"`
	Weight   float64 `json:"weight"`
	CFExpert float64 `json:"cf_expert"` // value * weight
}

type EligibilityResult struct {
	CF       float64             `json:"cf"`
	Kategori string              `json:"kategori"`
	Details  []EligibilityDetail `json:"details"`
}

type HTTPError struct {
	Code    int
	Message string
}

func (e *HTTPError) Error() string { return e.Message }

func NewHTTPError(code int, msg string) error {
	return &HTTPError{Code: code, Message: msg}
}

func ErrorStatus(err error, fallback int) int {
	var he *HTTPError
	if errors.As(err, &he) {
		return he.Code
	}
	return fallback
}

func EligibilityCategory(cf float64) string {
	switch {
	case cf >= 0.8:
		return "Sangat layak dijual"
	case cf >= 0.6:
		return "Layak jual"
	case cf >= 0.4:
		return "Perlu pengecekan lebih lanjut"
	default:
		return "Tidak layak jual"
	}
}

func defaultEligibilityWeights() map[string]float64 {
	return map[string]float64{
		"warna":       0.18,
		"tekstur":     0.18,
		"aroma":       0.18,
		"ukuran":      0.14,
		"kerusakan":   0.16,
		"umur_simpan": 0.16,
	}
}

func validateEligibilityWeights(w map[string]float64) error {
	required := []string{"warna", "tekstur", "aroma", "ukuran", "kerusakan", "umur_simpan"}
	for _, k := range required {
		if _, ok := w[k]; !ok {
			return errors.New("bobot pakar belum lengkap: " + k)
		}
	}
	return nil
}

// ambil bobot eligibility dari DB, fallback ke default kalau belum ada
func getEligibilityWeights() (map[string]float64, error) {
	w, err := GetWeightsMap("eligibility")
	if err != nil || len(w) == 0 {
		w = defaultEligibilityWeights()
	}
	if err := validateEligibilityWeights(w); err != nil {
		return nil, err
	}
	return w, nil
}

// hitung eligibility dari quality yang SUDAH ADA di DB (pakai db/tx)
func CalculateEligibilityCFWithDB(db *gorm.DB, productID uint) (*EligibilityResult, error) {
	var q models.ProductQuality
	if err := db.Where("product_id = ?", productID).First(&q).Error; err != nil {
		return nil, errors.New("penilaian kualitas produk belum ada")
	}

	w, err := getEligibilityWeights()
	if err != nil {
		return nil, err
	}

	// IMPORTANT:
	// Mapping label kamu: "utuh"=1 bagus, "busuk"=0 jelek.
	// Jadi kerusakan sudah berupa "skor kondisi" (baik=1), TIDAK PERLU dibalik.
	warna := clamp(q.Warna, 0, 1)
	tekstur := clamp(q.Tekstur, 0, 1)
	aroma := clamp(q.Aroma, 0, 1)
	ukuran := clamp(q.Ukuran, 0, 1)
	kerusakanBaik := clamp(q.Kerusakan, 0, 1)
	umur := clamp(q.UmurSimpan, 0, 1)

	factors := []Factor{
		{Value: warna, Weight: w["warna"]},
		{Value: tekstur, Weight: w["tekstur"]},
		{Value: aroma, Weight: w["aroma"]},
		{Value: ukuran, Weight: w["ukuran"]},
		{Value: kerusakanBaik, Weight: w["kerusakan"]},
		{Value: umur, Weight: w["umur_simpan"]},
	}

	cf := CombineCF(factors)

	details := []EligibilityDetail{
		{Factor: "warna", Value: warna, Weight: w["warna"], CFExpert: warna * w["warna"]},
		{Factor: "tekstur", Value: tekstur, Weight: w["tekstur"], CFExpert: tekstur * w["tekstur"]},
		{Factor: "aroma", Value: aroma, Weight: w["aroma"], CFExpert: aroma * w["aroma"]},
		{Factor: "ukuran", Value: ukuran, Weight: w["ukuran"], CFExpert: ukuran * w["ukuran"]},
		{Factor: "kerusakan", Value: kerusakanBaik, Weight: w["kerusakan"], CFExpert: kerusakanBaik * w["kerusakan"]},
		{Factor: "umur_simpan", Value: umur, Weight: w["umur_simpan"], CFExpert: umur * w["umur_simpan"]},
	}

	return &EligibilityResult{
		CF:       cf,
		Kategori: EligibilityCategory(cf),
		Details:  details,
	}, nil
}

// upsert product_eligibilities by product_id
func upsertEligibility(tx *gorm.DB, productID uint, res *EligibilityResult) error {
	elig := models.ProductEligibility{
		ProductID: productID,
		CF:        res.CF,
		Kategori:  res.Kategori,
	}

	var existing models.ProductEligibility
	err := tx.Where("product_id = ?", productID).First(&existing).Error

	if err != nil && !errors.Is(err, gorm.ErrRecordNotFound) {
		return err
	}

	if errors.Is(err, gorm.ErrRecordNotFound) {
		return tx.Create(&elig).Error
	}

	existing.CF = elig.CF
	existing.Kategori = elig.Kategori
	return tx.Save(&existing).Error
}

// gate rule: tolak kalau CF terlalu rendah
func shouldRejectEligibility(res *EligibilityResult) bool {
	return res.CF < 0.3
}

// ✅ FUNGSI UTAMA yang harus dipanggil controller:
// UPSERT quality -> hitung eligibility (pakai tx) -> kalau lolos gate, UPSERT eligibility
func UpsertQualityWithEligibilityGate(productID uint, input models.ProductQuality) (*EligibilityResult, error) {
	var out *EligibilityResult

	err := config.DB.Transaction(func(tx *gorm.DB) error {
		input.ProductID = productID

		// upsert quality
		var existing models.ProductQuality
		err := tx.Where("product_id = ?", productID).First(&existing).Error

		if errors.Is(err, gorm.ErrRecordNotFound) {
			if err := tx.Create(&input).Error; err != nil {
				return err
			}
		} else if err != nil {
			return err
		} else {
			existing.Warna = input.Warna
			existing.Tekstur = input.Tekstur
			existing.Aroma = input.Aroma
			existing.Ukuran = input.Ukuran
			existing.Kerusakan = input.Kerusakan
			existing.UmurSimpan = input.UmurSimpan
			if err := tx.Save(&existing).Error; err != nil {
				return err
			}
		}

		// hitung eligibility berdasarkan data terbaru dalam tx
		res, err := CalculateEligibilityCFWithDB(tx, productID)
		if err != nil {
			return err
		}

		// gate
		if shouldRejectEligibility(res) {
			return NewHTTPError(http.StatusUnprocessableEntity, "produk perlu ditindak lanjuti (kualitas ditolak)")
		}

		// simpan eligibility
		if err := upsertEligibility(tx, productID, res); err != nil {
			return fmt.Errorf("gagal menyimpan eligibility: %w", err)
		}

		out = res
		return nil
	})

	if err != nil {
		return nil, err
	}
	return out, nil
}


