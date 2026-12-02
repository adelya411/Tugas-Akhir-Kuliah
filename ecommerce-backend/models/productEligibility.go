package models

import "time"

type ProductEligibility struct {
	ID        uint      `gorm:"primaryKey"`
	ProductID uint      `gorm:"uniqueIndex;not null"`

	CF        float64   `gorm:"not null"`
	Kategori  string    `gorm:"size:50;not null"`

	VerifiedAt     *time.Time `gorm:"column:verified_at"`
	VerifiedAction *string    `gorm:"column:verified_action;size:50"`

	CreatedAt time.Time
	UpdatedAt time.Time

	Product   Product   `gorm:"foreignKey:ProductID"`
}
