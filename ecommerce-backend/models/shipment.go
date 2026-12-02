package models

import "gorm.io/gorm"

type Shipment struct {
	gorm.Model

	OrderID uint  `json:"order_id" gorm:"not null;index"`
	Order   Order `json:"order" gorm:"foreignKey:OrderID;constraint:OnUpdate:CASCADE,OnDelete:CASCADE;"`

	Kurir string `json:"kurir" gorm:"type:varchar(50);not null"`

	Resi string `json:"resi" gorm:"type:varchar(100);not null;uniqueIndex"`

	Status string `json:"status" gorm:"type:varchar(20);not null;default:'pending';index"`
	// pending | dikirim | diterima | gagal
	
}

