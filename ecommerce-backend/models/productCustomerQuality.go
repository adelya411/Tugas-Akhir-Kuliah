package models

import "gorm.io/gorm"

type ProductCustomerQuality struct {
	gorm.Model

	ReviewID  uint   `json:"review_id" gorm:"uniqueIndex;not null"`
	ProductID uint   `json:"product_id" gorm:"index;not null"`
	UserID    uint   `json:"user_id" gorm:"index;not null"`

	Review  Review  `json:"-" gorm:"foreignKey:ReviewID"`
	Product Product `json:"-" gorm:"foreignKey:ProductID"`
	User    User    `json:"-" gorm:"foreignKey:UserID"`

	Warna      float64 `json:"warna" gorm:"not null"`
	Tekstur    float64 `json:"tekstur" gorm:"not null"`
	Aroma      float64 `json:"aroma" gorm:"not null"`
	Ukuran     float64 `json:"ukuran" gorm:"not null"`
	Kerusakan  float64 `json:"kerusakan" gorm:"not null"`
	UmurSimpan float64 `json:"umur_simpan" gorm:"not null"`
}