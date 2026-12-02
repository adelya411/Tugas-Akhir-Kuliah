package models

import (
	"crypto/rand"
	"encoding/hex"
	"fmt"
	"time"

	"gorm.io/gorm"
)

type Order struct {
	gorm.Model

	UserID uint `json:"user_id" gorm:"index;not null"`

	Status string `json:"status" gorm:"type:varchar(30);default:'pending';not null"`
	// pending | paid | processing | shipped | completed | cancelled

	SubtotalHarga int `json:"subtotal_harga" gorm:"not null;default:0"`
	Ongkir        int `json:"ongkir" gorm:"not null;default:0"`

	TotalHarga  int    `json:"total_harga" gorm:"not null"`
	AlamatKirim string `json:"alamat_kirim" gorm:"type:text;not null"`

	OrderNo string `json:"order_no" gorm:"type:varchar(50);uniqueIndex"`
	PaymentMethod string `json:"payment_method" gorm:"type:varchar(20);default:'transfer';not null;index"`
	PaymentStatus string `json:"payment_status" gorm:"type:varchar(20);default:'unpaid';not null;index"`

	// Nomor pembayaran / kode bayar (untuk referensi user)
	// contoh: PAY-20260216-3f8kq
	PaymentRef string `json:"payment_ref" gorm:"type:varchar(60);uniqueIndex"`

	// Bank yang dipilih (BNI/BRI/BCA/Mandiri) - nullable
	Bank string `json:"bank,omitempty" gorm:"type:varchar(30)"`

	// batas waktu pembayaran (untuk countdown)
	PayUntil *time.Time `json:"pay_until,omitempty"`

	// bukti transfer (path/url file)
	PaymentProofURL string `json:"payment_proof_url,omitempty" gorm:"type:text"`

	// waktu pembayaran sukses (jika sudah paid)
	PaidAt *time.Time `json:"paid_at,omitempty"`

	SnapToken       string `json:"snap_token,omitempty" gorm:"type:varchar(255)"`
	SnapRedirectURL string `json:"snap_redirect_url,omitempty" gorm:"type:text"`

	Items []OrderItem `json:"items" gorm:"foreignKey:OrderID;constraint:OnUpdate:CASCADE,OnDelete:CASCADE;"`
	User  User        `json:"-" gorm:"foreignKey:UserID"`
	Shipment *Shipment   `json:"shipment,omitempty" gorm:"foreignKey:OrderID;references:ID"`
}

func (o *Order) BeforeCreate(tx *gorm.DB) error {
	// set default pay until: 2 jam
	if o.PayUntil == nil {
		t := time.Now().Add(2 * time.Hour)
		o.PayUntil = &t
	}

	// generate payment ref if empty
	if o.PaymentRef == "" {
		o.PaymentRef = generatePaymentRef()
	}

	// order_no butuh ID, sedangkan BeforeCreate belum ada ID.
	// kita isi placeholder dulu, nanti AfterCreate update order_no berbasis ID.
	if o.OrderNo == "" {
		o.OrderNo = "PENDING"
	}

	return nil
}

// AfterCreate: update order_no pakai ID yang sudah ada
func (o *Order) AfterCreate(tx *gorm.DB) error {
	if o.OrderNo != "" && o.OrderNo != "PENDING" {
		return nil
	}

	date := time.Now().Format("20060102")
	orderNo := fmt.Sprintf("MAMI-%s-%06d", date, o.ID)

	return tx.Model(o).Update("order_no", orderNo).Error
}

func generatePaymentRef() string {
	// random 3 bytes => 6 hex chars
	b := make([]byte, 3)
	_, _ = rand.Read(b)

	date := time.Now().Format("20060102")
	return fmt.Sprintf("PAY-%s-%s", date, hex.EncodeToString(b))
}

