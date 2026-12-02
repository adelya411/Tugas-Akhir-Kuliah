package models

import "gorm.io/gorm"

type Product struct {
	gorm.Model

	UserID     uint   `json:"user_id" gorm:"index;not null"` // petani (owner)
	Nama       string `json:"nama" gorm:"type:varchar(120);not null"`
	Deskripsi  string `json:"deskripsi" gorm:"type:text;not null"`
	Kategori   string `json:"kategori" gorm:"type:varchar(60);index;not null"`
	Harga      int    `json:"harga" gorm:"not null"`
	Stok       int    `json:"stok" gorm:"not null"`
	FotoProduk string `json:"foto_produk" gorm:"type:text;not null"`

	AvgRating   float64 `json:"avg_rating" gorm:"default:0"`
	TotalReview int     `json:"total_review" gorm:"default:0"`
	Terjual     int     `json:"terjual" gorm:"-"`

	User User `json:"-" gorm:"foreignKey:UserID"`
	Eligibility *ProductEligibility `json:"eligibility,omitempty" gorm:"foreignKey:ProductID;references:ID"`
}
