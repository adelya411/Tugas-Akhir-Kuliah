package config

import (
	"log"

	"ecommerce-backend/models"
)

func SeedExpertWeights() {
	seedEligibilityWeights()
	seedCustomerQualityWeights()
	seedRecommendationWeights()
}

func upsertWeight(w models.ExpertWeight) {
	var existing models.ExpertWeight
	err := DB.Where("context = ? AND factor = ?", w.Context, w.Factor).First(&existing).Error
	if err != nil {
		item := w
		if err := DB.Create(&item).Error; err != nil {
			log.Printf("❌ Gagal seed weight (%s/%s): %v", w.Context, w.Factor, err)
		}
	} else {
		existing.Weight = w.Weight
		existing.IsActive = w.IsActive
		DB.Save(&existing)
	}
}

func seedEligibilityWeights() {
	weights := []models.ExpertWeight{
		{Context: "eligibility", Factor: "warna", Weight: 0.18, IsActive: true},
		{Context: "eligibility", Factor: "tekstur", Weight: 0.18, IsActive: true},
		{Context: "eligibility", Factor: "aroma", Weight: 0.18, IsActive: true},
		{Context: "eligibility", Factor: "ukuran", Weight: 0.14, IsActive: true},
		{Context: "eligibility", Factor: "kerusakan", Weight: 0.16, IsActive: true},
		{Context: "eligibility", Factor: "umur_simpan", Weight: 0.16, IsActive: true},
	}

	for _, w := range weights {
		upsertWeight(w)
	}
}

func seedCustomerQualityWeights() {
	weights := []models.ExpertWeight{
		{Context: "customer_quality", Factor: "warna", Weight: 0.18, IsActive: true},
		{Context: "customer_quality", Factor: "tekstur", Weight: 0.18, IsActive: true},
		{Context: "customer_quality", Factor: "aroma", Weight: 0.18, IsActive: true},
		{Context: "customer_quality", Factor: "ukuran", Weight: 0.14, IsActive: true},
		{Context: "customer_quality", Factor: "kerusakan", Weight: 0.16, IsActive: true},
		{Context: "customer_quality", Factor: "umur_simpan", Weight: 0.16, IsActive: true},
	}

	for _, w := range weights {
		upsertWeight(w)
	}
}

func seedRecommendationWeights() {
	weights := []models.ExpertWeight{
		{Context: "recommendation", Factor: "kategori", Weight: 0.25, IsActive: true},
		{Context: "recommendation", Factor: "harga", Weight: 0.20, IsActive: true},
		{Context: "recommendation", Factor: "rating", Weight: 0.20, IsActive: true},
		{Context: "recommendation", Factor: "review", Weight: 0.15, IsActive: true},
		{Context: "recommendation", Factor: "stok", Weight: 0.10, IsActive: true},
		{Context: "recommendation", Factor: "quality", Weight: 0.10, IsActive: true},
	}

	for _, w := range weights {
		upsertWeight(w)
	}
}

