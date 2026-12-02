package services

import (
	"errors"
	"strings"

	"ecommerce-backend/config"
	"ecommerce-backend/models"
)

type RecommendationInput struct {
	PreferredCategory string // opsional, dari query ?kategori=bawang
	MaxPrice          float64 // opsional, untuk normalize harga (kalau 0 pakai default)
	MaxReview         float64 // opsional
	MaxStock          float64 // opsional
}

func GetWeightsMap(context string) (map[string]float64, error) {
	var weights []models.ExpertWeight
	if err := config.DB.Where("context = ? AND is_active = ?", context, true).Find(&weights).Error; err != nil {
		return nil, err
	}
	if len(weights) == 0 {
		return nil, errors.New("bobot pakar belum diset")
	}

	m := map[string]float64{}
	for _, w := range weights {
		m[w.Factor] = w.Weight
	}
	return m, nil
}

// kategori score versi default:
// - jika preferredCategory kosong -> netral 0.5
// - jika sama -> 1
// - jika beda -> 0
func categoryScore(productCategory, preferred string) float64 {
	p := strings.TrimSpace(strings.ToLower(productCategory))
	goal := strings.TrimSpace(strings.ToLower(preferred))
	if goal == "" {
		return 0.5
	}
	if p == goal {
		return 1.0
	}
	return 0.0
}

// Hitung CF rekomendasi untuk 1 product
func CalculateRecommendationCF(p models.Product, w map[string]float64, in RecommendationInput) float64 {
	ratingScore := Normalize(p.AvgRating, 5)

	// review: makin banyak makin bagus
	maxReview := in.MaxReview
	if maxReview <= 0 {
		maxReview = 50
	}
	reviewScore := Normalize(float64(p.TotalReview), maxReview)

	// harga: makin murah makin bagus
	maxPrice := in.MaxPrice
	if maxPrice <= 0 {
		maxPrice = 100000
	}
	priceScore := 1 - Normalize(float64(p.Harga), maxPrice)

	// kategori
	katScore := categoryScore(p.Kategori, in.PreferredCategory)

	factors := []Factor{
		{Value: ratingScore, Weight: w["rating"]},
		{Value: reviewScore, Weight: w["review"]},
		{Value: katScore, Weight: w["kategori"]},
		{Value: priceScore, Weight: w["harga"]},
	}

	return CombineCF(factors)
}
