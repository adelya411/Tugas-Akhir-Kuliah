package controllers

import (
	"net/http"
	"strconv"

	"ecommerce-backend/config"
	"ecommerce-backend/models"
	"ecommerce-backend/services"

	"github.com/gin-gonic/gin"
)

// GenerateSnapToken membuat token Midtrans Snap untuk pembayaran order
// POST /payments/:id/snap
func GenerateSnapToken(c *gin.Context) {
	orderIDStr := c.Param("id")
	orderID, err := strconv.Atoi(orderIDStr)
	if err != nil || orderID <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "ID order tidak valid"})
		return
	}

	userID := c.GetUint("user_id")
	role := c.GetString("role")

	var order models.Order
	q := config.DB.Where("id = ?", orderID)
	if role != "Admin" {
		q = q.Where("user_id = ?", userID)
	}

	if err := q.First(&order).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Pesanan tidak ditemukan"})
		return
	}

	if order.Status == "paid" || order.PaymentStatus == "paid" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Pesanan ini sudah dibayar"})
		return
	}

	// Ambil data user
	var user models.User
	if err := config.DB.First(&user, order.UserID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Data pengguna tidak ditemukan"})
		return
	}

	snapToken, redirectURL, err := services.CreateSnapTransaction(&order, &user)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membuat transaksi Midtrans: " + err.Error()})
		return
	}

	// Simpan token ke database
	order.SnapToken = snapToken
	order.SnapRedirectURL = redirectURL
	config.DB.Model(&order).Updates(map[string]interface{}{
		"snap_token":        snapToken,
		"snap_redirect_url": redirectURL,
	})

	// Perbarui tabel payments jika ada
	config.DB.Model(&models.Payment{}).
		Where("order_id = ?", order.ID).
		Updates(map[string]interface{}{
			"snap_token":        snapToken,
			"snap_redirect_url": redirectURL,
		})

	cfg := services.GetMidtransConfig()

	c.JSON(http.StatusOK, gin.H{
		"message":      "Snap token berhasil dibuat",
		"snap_token":   snapToken,
		"redirect_url": redirectURL,
		"client_key":   cfg.ClientKey,
	})
}

// MidtransNotificationHandler menerima webhook notifikasi otomatis dari Midtrans
// POST /payments/midtrans/notification (Public webhook endpoint)
func MidtransNotificationHandler(c *gin.Context) {
	var payload services.MidtransNotificationPayload
	if err := c.ShouldBindJSON(&payload); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Format payload tidak valid: " + err.Error()})
		return
	}

	// Verifikasi signature jika signature key dikirim
	if payload.SignatureKey != "" {
		valid := services.VerifyMidtransSignature(
			payload.OrderID,
			payload.StatusCode,
			payload.GrossAmount,
			payload.SignatureKey,
		)
		if !valid {
			c.JSON(http.StatusUnauthorized, gin.H{"error": "Signature key tidak valid"})
			return
		}
	}

	if err := services.ProcessMidtransWebhook(&payload); err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": err.Error()})
		return
	}

	c.JSON(http.StatusOK, gin.H{
		"status":  "ok",
		"message": "Notifikasi Midtrans berhasil diproses",
	})
}
