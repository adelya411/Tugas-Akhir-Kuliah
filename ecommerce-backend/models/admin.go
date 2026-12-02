package models

import "gorm.io/gorm"

type Admin struct {
	gorm.Model

	NamaLengkap string `json:"nama_lengkap" gorm:"type:varchar(100);not null"`
	Username    string `json:"username" gorm:"type:varchar(50);uniqueIndex;not null"`
	Email       string `json:"email" gorm:"type:varchar(100);uniqueIndex;not null"`
	Password    string `json:"-" gorm:"type:varchar(255);not null"` // jangan expose ke response
	NoTelepon   string `json:"no_telepon" gorm:"type:varchar(20);uniqueIndex"`
}
