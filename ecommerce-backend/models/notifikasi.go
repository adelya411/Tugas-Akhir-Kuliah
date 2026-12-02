package models

import "gorm.io/gorm"

type Notification struct {
	gorm.Model

	UserID uint `json:"user_id" gorm:"index;not null"`
	
	Type    string `json:"type" gorm:"size:30;not null;index"` // order | payment | shipment
	Title   string `json:"title" gorm:"type:varchar(150);not null"`
	Message string `json:"message" gorm:"type:text;not null"`

	IsRead bool `json:"is_read" gorm:"default:false;index"`
}
