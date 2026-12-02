package models

import "gorm.io/gorm"

type Review struct {
	gorm.Model

	UserID uint `json:"user_id" gorm:"not null;index"`
	User   User `json:"user" gorm:"foreignKey:UserID"`

	ProductID uint    `json:"product_id" gorm:"not null;index"`
	Product   Product `json:"product" gorm:"foreignKey:ProductID"`

	OrderID uint  `json:"order_id" gorm:"not null;index"`
	Order   Order `json:"order" gorm:"foreignKey:OrderID"`

	Rating  int    `json:"rating" gorm:"type:int;not null;check:rating >= 1 AND rating <= 5"`
	Komentar string `json:"komentar" gorm:"type:text"`

	// 🔒 BATAS EDIT REVIEW
	EditedCount int `json:"edited_count" gorm:"type:int;default:0"`
}
