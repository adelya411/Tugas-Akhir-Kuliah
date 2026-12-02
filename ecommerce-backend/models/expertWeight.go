package models

import "gorm.io/gorm"

type ExpertWeight struct {
	gorm.Model
	Context  string  `json:"context" gorm:"type:varchar(50);index;not null"` // "eligibility" | "recommendation"
	Factor   string  `json:"factor" gorm:"type:varchar(50);index;not null"`  // "warna","tekstur",...
	Weight   float64 `json:"weight" gorm:"not null"`                         // 0..1
	IsActive bool    `json:"is_active" gorm:"default:true"`
}
