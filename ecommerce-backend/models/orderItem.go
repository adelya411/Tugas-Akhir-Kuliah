package models

import "gorm.io/gorm"

type OrderItem struct {
	gorm.Model

	OrderID   uint `json:"order_id" gorm:"index;not null"`
	ProductID uint `json:"product_id" gorm:"index;not null"`

	Jumlah int `json:"jumlah" gorm:"not null"`
	Harga  int `json:"harga" gorm:"not null"` // harga saat dipesan (fixed)

	Product Product `json:"product" gorm:"foreignKey:ProductID"`
}
 