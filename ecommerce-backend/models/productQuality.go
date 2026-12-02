package models

import "gorm.io/gorm"

type ProductQuality struct {
	gorm.Model

	ProductID uint    `json:"product_id" gorm:"uniqueIndex;not null"`
	Product   Product `json:"-" gorm:"foreignKey:ProductID"`

	// Nilai evidence 0..1 (hasil input/konversi)
	Warna          float64 `json:"warna" gorm:"not null"`
	Tekstur        float64 `json:"tekstur" gorm:"not null"`
	Aroma          float64 `json:"aroma" gorm:"not null"`
	Ukuran         float64 `json:"ukuran" gorm:"not null"`
	Kerusakan      float64 `json:"kerusakan" gorm:"not null"`   // tingkat kerusakan (semakin kecil kerusakan, semakin bagus)
	UmurSimpan     float64 `json:"umur_simpan" gorm:"not null"` // 0..1
}
