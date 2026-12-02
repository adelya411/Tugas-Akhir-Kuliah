package models

import "gorm.io/gorm"

type Store struct {
	gorm.Model

	OwnerID        uint   `json:"owner_id" gorm:"not null;index;unique"` // 1 petani 1 toko
	NamaToko       string `json:"nama_toko" gorm:"type:varchar(120);not null"`
	JamOperasional string `json:"jam_operasional" gorm:"type:varchar(120);not null"`

	Owner User `json:"owner" gorm:"foreignKey:OwnerID;references:ID;constraint:OnUpdate:CASCADE,OnDelete:CASCADE;"`
}
