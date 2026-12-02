package services

import (
	"errors"

	"ecommerce-backend/config"
	"ecommerce-backend/models"

	"gorm.io/gorm"
)

// Ambil eligibility yang tersimpan (read-only).
// Cocok untuk endpoint GET /cf/eligibility/products/:id
func GetStoredEligibility(productID uint) (*models.ProductEligibility, error) {
	var elig models.ProductEligibility

	err := config.DB.
		Preload("Product").
		Where("product_id = ?", productID).
		First(&elig).Error

	if errors.Is(err, gorm.ErrRecordNotFound) {
		return nil, errors.New("eligibility belum ada (isi quality dulu)")
	}
	if err != nil {
		return nil, err
	}

	return &elig, nil
}
