package models

import "gorm.io/gorm"

type Payment struct {
	gorm.Model

	OrderID uint  `json:"order_id" gorm:"not null;index"`
	Order   Order `json:"order" gorm:"foreignKey:OrderID;constraint:OnUpdate:CASCADE,OnDelete:CASCADE;"`

	Metode string `json:"metode" gorm:"type:varchar(20);not null;index"`
	// transfer | e-wallet 

	Subtotal   int `json:"subtotal" gorm:"not null;default:0"` // total barang (tanpa ongkir)
	Ongkir     int `json:"ongkir" gorm:"not null;default:0"`   // biaya jasa kurir

	TotalBayar int `json:"total_bayar" gorm:"not null"`

	Status string `json:"status" gorm:"type:varchar(20);not null;default:'pending';index"`
	// pending | paid | failed | expired

	BuktiBayar string `json:"bukti_bayar" gorm:"type:text"` // optional

	SnapToken       string `json:"snap_token,omitempty" gorm:"type:varchar(255)"`
	SnapRedirectURL string `json:"snap_redirect_url,omitempty" gorm:"type:text"`
}
