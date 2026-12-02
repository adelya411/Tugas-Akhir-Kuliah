package controllers

import (
	"fmt"
	"net/http"
	"time"

	"ecommerce-backend/config"
	"ecommerce-backend/helpers"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
)

// POST /payments
// Menerima multipart/form-data:
//   - order_id       (required)
//   - payment_method (opsional, default: transfer)
//   - bank           (wajib jika payment_method=transfer)
//   - bukti_bayar    (opsional, file gambar bukti transfer)
func CreatePayment(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang dapat membuat pembayaran"})
		return
	}

	var input struct {
		OrderID       uint   `form:"order_id" json:"order_id" binding:"required"`
		PaymentMethod string `form:"payment_method" json:"payment_method"`
		Bank          string `form:"bank" json:"bank"`
	}

	if err := c.ShouldBind(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid", "details": err.Error()})
		return
	}

	var order models.Order
	if err := config.DB.Where("id = ? AND user_id = ?", input.OrderID, userID).First(&order).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}

	// default payment method
	if input.PaymentMethod == "" {
		input.PaymentMethod = "transfer"
	}
	if input.PaymentMethod == "transfer" && input.Bank == "" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "bank wajib diisi untuk transfer"})
		return
	}

	order.PaymentMethod = input.PaymentMethod
	order.Bank = input.Bank

	// set pay until kalau kosong
	if order.PayUntil == nil {
		t := time.Now().Add(2 * time.Hour)
		order.PayUntil = &t
	}

	// set status pembayaran
	if order.PaymentStatus == "" {
		order.PaymentStatus = "unpaid"
	}
	if order.Status == "" {
		order.Status = "waiting_payment"
	}

	// --- Handle upload bukti bayar (opsional) ---
	file, fileErr := c.FormFile("bukti_bayar")
	if fileErr == nil && file != nil {
		filename := fmt.Sprintf("uploads/payments/order_%d_%d_%s", order.ID, time.Now().Unix(), file.Filename)
		if err := c.SaveUploadedFile(file, filename); err != nil {
			c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan file bukti bayar"})
			return
		}
		order.PaymentProofURL = filename
		order.PaymentStatus = "submitted"
		order.Status = "payment_submitted"
	}

	if err := config.DB.Save(&order).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membuat pembayaran"})
		return
	}

	// sync ke tabel payments
	var payment models.Payment
	if errPay := config.DB.Where("order_id = ?", order.ID).First(&payment).Error; errPay != nil {
		payment = models.Payment{
			OrderID:    order.ID,
			Metode:     order.PaymentMethod,
			Subtotal:   order.SubtotalHarga,
			Ongkir:     order.Ongkir,
			TotalBayar: order.TotalHarga,
			Status:     order.PaymentStatus,
			BuktiBayar: order.PaymentProofURL,
		}
		_ = config.DB.Create(&payment).Error
	} else {
		payment.Metode = order.PaymentMethod
		payment.TotalBayar = order.TotalHarga
		payment.Status = order.PaymentStatus
		if order.PaymentProofURL != "" {
			payment.BuktiBayar = order.PaymentProofURL
		}
		_ = config.DB.Save(&payment).Error
	}

	if order.PaymentStatus == "submitted" {
		helpers.CreateNotification(
			userID,
			"payment",
			"Bukti pembayaran dikirim",
			"Bukti pembayaran kamu berhasil diupload. Menunggu verifikasi.",
		)
	}

	c.JSON(http.StatusCreated, gin.H{
		"message": "Pembayaran dibuat",
		"data":    order,
	})
}

// GET /payments/:id
// id = order_id (biar simple)
func GetPaymentDetail(c *gin.Context) {
	id := c.Param("id")
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	var order models.Order
	q := config.DB.Preload("Items").Preload("Items.Product")

	// pelanggan hanya bisa lihat order miliknya
	if role == "Pelanggan" {
		q = q.Where("id = ? AND user_id = ?", id, userID)
	} else {
		// Admin/Petani boleh lihat (sesuaikan kebutuhan)
		q = q.Where("id = ?", id)
	}

	if err := q.First(&order).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Pembayaran / order tidak ditemukan"})
		return
	}

	// data rekening tujuan (cepat: hardcode; boleh juga dari config/env)
	payInfo := gin.H{
		"bank":         order.Bank,
		"account_name": "MAMI Official",
		"account_no":   "1234567890",
	}

	c.JSON(http.StatusOK, gin.H{
		"data": gin.H{
			"order_id":        order.ID,
			"order_no":        order.OrderNo,
			"status":          order.Status,
			"payment_status":  order.PaymentStatus,
			"payment_method":  order.PaymentMethod,
			"payment_ref":     order.PaymentRef,
			"pay_until":       order.PayUntil,
			"subtotal_harga":  order.SubtotalHarga,
			"ongkir":          order.Ongkir,
			"total_harga":     order.TotalHarga,
			"alamat_kirim":    order.AlamatKirim,
			"items":           order.Items,
			"pay_info":        payInfo,
			"proof_url":       order.PaymentProofURL,
		},
	})
}

// POST /payments/:id/proof
// func UploadPaymentProof(c *gin.Context) {
// 	id := c.Param("id")
// 	userID := c.GetUint("user_id")
// 	role := c.GetString("role")

// 	if role != "Pelanggan" {
// 		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang dapat upload bukti pembayaran"})
// 		return
// 	}

// 	var order models.Order
// 	if err := config.DB.Where("id = ? AND user_id = ?", id, userID).First(&order).Error; err != nil {
// 		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
// 		return
// 	}

// 	// cek expired
// 	if order.PayUntil != nil && time.Now().After(*order.PayUntil) && order.PaymentStatus != "paid" {
// 		order.PaymentStatus = "expired"
// 		order.Status = "expired"
// 		_ = config.DB.Save(&order).Error
// 		c.JSON(http.StatusBadRequest, gin.H{"error": "Pembayaran sudah expired"})
// 		return
// 	}

// 	file, err := c.FormFile("file")
// 	if err != nil {
// 		c.JSON(http.StatusBadRequest, gin.H{"error": "File bukti bayar wajib diupload (field: file)"})
// 		return
// 	}

// 	// folder upload
// 	baseDir := "uploads/payments"
// 	_ = os.MkdirAll(baseDir, 0755)

// 	filename := fmt.Sprintf("order_%d_%d_%s", order.ID, time.Now().Unix(), filepath.Base(file.Filename))
// 	path := filepath.Join(baseDir, filename)

// 	if err := c.SaveUploadedFile(file, path); err != nil {
// 		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan file"})
// 		return
// 	}

// 	order.PaymentProofURL = path
// 	order.PaymentStatus = "submitted"
// 	order.Status = "payment_submitted"

// 	if err := config.DB.Save(&order).Error; err != nil {
// 		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update pembayaran"})
// 		return
// 	}

// 	helpers.CreateNotification(
// 		order.UserID,
// 		"payment",
// 		"Bukti pembayaran dikirim",
// 		"Bukti pembayaran kamu berhasil diupload. Menunggu verifikasi.",
// 	)

// 	c.JSON(http.StatusOK, gin.H{
// 		"message": "Bukti pembayaran berhasil diupload",
// 		"data":    order,
// 	})
// }

// GET /admin/payments?status=submitted
func GetAllPayments(c *gin.Context) {
  role := c.GetString("role")
  if role != "Admin" {
    c.JSON(403, gin.H{"error":"Hanya admin"})
    return
  }

  status := c.Query("status") // submitted, unpaid, paid, failed, expired
  q := config.DB.Model(&models.Order{})

  if status != "" {
    q = q.Where("payment_status = ?", status)
  }

  var orders []models.Order
  if err := q.Order("updated_at desc").Find(&orders).Error; err != nil {
    c.JSON(500, gin.H{"error":"Gagal mengambil data"})
    return
  }

  c.JSON(200, gin.H{"data": orders})
}


// PUT /payments/:id/verify (Admin)
func VerifyPayment(c *gin.Context) {
	id := c.Param("id")
	role := c.GetString("role")

	if role != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya admin yang dapat verifikasi pembayaran"})
		return
	}

	var input struct {
		Action string `json:"action" binding:"required"` // approve | reject
		Note   string `json:"note"`                      // optional
	}
	if err := c.ShouldBindJSON(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	var order models.Order
	if err := config.DB.First(&order, id).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}

	switch input.Action {
	case "approve":
		now := time.Now()
		order.PaymentStatus = "paid"
		order.Status = "paid"
		order.PaidAt = &now

		helpers.CreateNotification(
			order.UserID,
			"payment",
			"Pembayaran diterima",
			"Pembayaran kamu sudah diverifikasi. Pesanan diproses.",
		)

	case "reject":
		order.PaymentStatus = "failed"
		order.Status = "waiting_payment" // atau cancelled
		helpers.CreateNotification(
			order.UserID,
			"payment",
			"Pembayaran ditolak",
			"Pembayaran kamu ditolak. Silakan upload bukti yang benar.",
		)

	default:
		c.JSON(http.StatusBadRequest, gin.H{"error": "action harus approve atau reject"})
		return
	}

	if err := config.DB.Save(&order).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update status pembayaran"})
		return
	}

	// sync ke tabel payments
	payStatus := "paid"
	if input.Action == "reject" {
		payStatus = "failed"
	}
	_ = config.DB.Model(&models.Payment{}).
		Where("order_id = ?", order.ID).
		Update("status", payStatus).Error

	c.JSON(http.StatusOK, gin.H{"message": "Status pembayaran diperbarui", "data": order})
}

// PUT /payments/:id/cancel
func CancelPayment(c *gin.Context) {
	id := c.Param("id")
	role := c.GetString("role")

	if role != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya admin yang dapat membatalkan pembayaran"})
		return
	}

	var order models.Order
	if err := config.DB.First(&order, id).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}

	order.PaymentStatus = "expired"
	order.Status = "expired"

	if err := config.DB.Save(&order).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membatalkan pembayaran"})
		return
	}

	// sync ke tabel payments
	_ = config.DB.Model(&models.Payment{}).
		Where("order_id = ?", order.ID).
		Update("status", "expired").Error

	helpers.CreateNotification(
		order.UserID,
		"payment",
		"Pembayaran dibatalkan",
		"Pembayaran dibatalkan/expired. Silakan buat pesanan ulang.",
	)

	c.JSON(http.StatusOK, gin.H{"message": "Pembayaran dibatalkan", "data": order})
}
