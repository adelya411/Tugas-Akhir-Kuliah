package controllers

import (
	"net/http"
	"time"
	"fmt"
	"strings"

	"ecommerce-backend/config"
	"ecommerce-backend/dto"
	"ecommerce-backend/helpers"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
	"github.com/gin-gonic/gin/binding"
	"gorm.io/gorm/clause"
)

// CREATE ORDER (1 produk per order)
func CreateOrder(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang boleh membuat pesanan"})
		return
	}

	var input struct {
		ProductID     uint   `form:"product_id" json:"product_id" binding:"required"`
		Jumlah        int    `form:"jumlah" json:"jumlah" binding:"required"`
		PaymentMethod string `form:"payment_method" json:"payment_method"`
		Bank          string `form:"bank" json:"bank"`
	}


   ct := c.GetHeader("Content-Type")
	var err error

	if strings.Contains(ct, "application/json") {
		err = c.ShouldBindJSON(&input)
	} else {
		err = c.ShouldBindWith(&input, binding.Form)
	}

	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error":   "Data tidak valid",
			"details": err.Error(),
			"content_type": ct,
		})
		return
	}


	if input.Jumlah <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Jumlah harus lebih dari 0"})
		return
	}

	// default payment method
	if input.PaymentMethod == "" {
		input.PaymentMethod = "transfer"
	}

	// ambil user untuk alamat kirim
	var user models.User
	if err := config.DB.First(&user, userID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "User tidak ditemukan"})
		return
	}
	if user.Alamat == "" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Alamat pengiriman belum diisi di profil"})
		return
	}

	tx := config.DB.Begin()
	defer func() {
		if r := recover(); r != nil {
			tx.Rollback()
		}
	}()

	// lock produk supaya stok aman
	var product models.Product
	if err := tx.Clauses(clause.Locking{Strength: "UPDATE"}).
		First(&product, input.ProductID).Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusNotFound, gin.H{"error": "Produk tidak ditemukan"})
		return
	}

	if product.Stok < input.Jumlah {
		tx.Rollback()
		c.JSON(http.StatusBadRequest, gin.H{"error": "Stok tidak mencukupi"})
		return
	}

	subtotal := product.Harga * input.Jumlah
	ongkir := 10000 // cepat: hardcode dulu, nanti bisa hitung
	total := subtotal + ongkir

	// set pay_until
	payUntil := time.Now().Add(2 * time.Hour)

	// buat order (status bayar)
	order := models.Order{
		UserID:         userID,
		Status:         "waiting_payment",
		PaymentStatus:  "unpaid",
		PaymentMethod:  input.PaymentMethod,
		Bank:           input.Bank,

		SubtotalHarga:  subtotal,
		Ongkir:         ongkir,
		TotalHarga:     total,
		AlamatKirim:    user.Alamat,
		PayUntil:       &payUntil,
	}

	if err := tx.Create(&order).Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membuat order"})
		return
	}

	// buat order item (snapshot harga)
	orderItem := models.OrderItem{
		OrderID:   order.ID,
		ProductID: product.ID,
		Jumlah:    input.Jumlah,
		Harga:     product.Harga,
	}

	if err := tx.Create(&orderItem).Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membuat item pesanan"})
		return
	}

	// buat data payment di tabel payments
	payment := models.Payment{
		OrderID:    order.ID,
		Metode:     order.PaymentMethod,
		Subtotal:   subtotal,
		Ongkir:     ongkir,
		TotalBayar: total,
		Status:     "pending",
	}
	if err := tx.Create(&payment).Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membuat data pembayaran"})
		return
	}

	// kurangi stok
	product.Stok -= input.Jumlah
	if err := tx.Save(&product).Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update stok"})
		return
	}

	if err := tx.Commit().Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan transaksi"})
		return
	}

	// notif pelanggan
	helpers.CreateNotification(
		userID,
		"order",
		"Pesanan dibuat",
		"Pesanan kamu berhasil dibuat. Silakan lanjutkan pembayaran.",
	)

	// notif petani (pemilik produk)
	helpers.CreateNotification(
		product.UserID,
		"order",
		"Ada pesanan baru",
		"Ada pesanan baru untuk produk: "+product.Nama,
	)

	c.JSON(http.StatusCreated, gin.H{
		"message":   "Pesanan berhasil dibuat",
		"order_id":  order.ID,
		"order_no":  order.OrderNo,
		"payment_ref": order.PaymentRef,
		"data":      order,
	})
}

func GetAllOrders(c *gin.Context) {
	role := c.GetString("role")
	if role != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya admin yang dapat melihat semua order"})
		return
	}

	var orders []models.Order
	err := config.DB.Preload("Items").Preload("Items.Product").
		Order("created_at desc").
		Find(&orders).Error

	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data order"})
		return
	}

	responses := make([]dto.OrderResponse, 0, len(orders))
	for _, o := range orders {
		responses = append(responses, mapOrderToDTO(o))
	}

	c.JSON(http.StatusOK, gin.H{"data": responses})
}

func CancelOrder(c *gin.Context) {
	orderID := c.Param("id")
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang dapat membatalkan order"})
		return
	}

	var order models.Order
	if err := config.DB.Where("id = ? AND user_id = ?", orderID, userID).First(&order).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}

	// hanya boleh cancel kalau belum dibayar
	if order.Status != "waiting_payment" && order.Status != "pending" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Order tidak bisa dibatalkan pada status ini"})
		return
	}

	order.Status = "cancelled"
	if err := config.DB.Save(&order).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membatalkan order"})
		return
	}

	helpers.CreateNotification(
		userID,
		"order",
		"Pesanan dibatalkan",
		"Pesanan kamu berhasil dibatalkan.",
	)

	c.JSON(http.StatusOK, gin.H{"message": "Order dibatalkan", "data": order})
}

func UploadPaymentProof(c *gin.Context) {
	orderID := c.Param("id")
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang dapat upload bukti pembayaran"})
		return
	}

	var order models.Order
	if err := config.DB.Where("id = ? AND user_id = ?", orderID, userID).First(&order).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}

	// validasi status
	if order.PaymentStatus == "paid" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Order sudah dibayar"})
		return
	}

	file, err := c.FormFile("file")
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "File bukti bayar wajib diupload"})
		return
	}

	// simpan file (contoh sederhana)
	// pastikan folder ada: ./uploads/payments
	filename := fmt.Sprintf("uploads/payments/order_%d_%d_%s", order.ID, time.Now().Unix(), file.Filename)
	if err := c.SaveUploadedFile(file, filename); err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan file"})
		return
	}

	order.PaymentProofURL = filename
	order.PaymentStatus = "submitted"
	order.Status = "payment_submitted"
	if err := config.DB.Save(&order).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update pembayaran"})
		return
	}

	// sync ke tabel payments
	_ = config.DB.Model(&models.Payment{}).
		Where("order_id = ?", order.ID).
		Updates(map[string]interface{}{
			"bukti_bayar": filename,
			"status":      "submitted",
		}).Error

	c.JSON(http.StatusOK, gin.H{
		"message": "Bukti pembayaran berhasil diupload, menunggu verifikasi",
		"data":    order,
	})
}

// ADMIN: UPDATE ORDER STATUS
func UpdateOrderStatus(c *gin.Context) {
	orderID := c.Param("id")
	role := c.GetString("role")

	if role != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya admin yang boleh update status order"})
		return
	}

	var input struct {
		Status string `json:"status" binding:"required"`
	}
	if err := c.ShouldBindJSON(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Status wajib diisi"})
		return
	}

	validStatus := map[string]bool{
		"pending":    true,
		"paid":       true,
		"processing": true,
		"shipped":    true,
		"completed":  true,
		"cancelled":  true,
	}
	if !validStatus[input.Status] {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Status tidak valid"})
		return
	}

	var order models.Order
	if err := config.DB.First(&order, orderID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}

	order.Status = input.Status
	if err := config.DB.Save(&order).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update status order"})
		return
	}

	// ✅ notif pelanggan
	helpers.CreateNotification(
		order.UserID,
		"order",
		"Status pesanan diperbarui",
		"Status pesanan kamu sekarang: "+order.Status,
	)

	c.JSON(http.StatusOK, gin.H{
		"message": "Status order berhasil diupdate",
		"data":    order,
	})
}

// PETANI: UPDATE ORDER STATUS (khusus order yang produknya miliknya)
func UpdateOrderByPetani(c *gin.Context) {
	orderID := c.Param("id")
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Akses petani saja"})
		return
	}

	var input struct {
		Status string `json:"status" binding:"required"`
	}
	if err := c.ShouldBindJSON(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Status wajib diisi"})
		return
	}

	// petani hanya boleh set status ini
	if input.Status != "processing" && input.Status != "shipped" && input.Status != "completed" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Status tidak diizinkan"})
		return
	}

	// ambil order + item + product
	var order models.Order
	if err := config.DB.Preload("Items").Preload("Items.Product").First(&order, orderID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}
	if len(order.Items) == 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Order tidak memiliki item"})
		return
	}

	item := order.Items[0]
	if item.Product.UserID != userID {
		c.JSON(http.StatusForbidden, gin.H{"error": "Kamu tidak berhak mengubah order ini"})
		return
	}

	// validasi transisi status
	switch input.Status {
	case "processing":
		if order.Status != "paid" {
			c.JSON(http.StatusBadRequest, gin.H{"error": "Order harus berstatus paid sebelum processing"})
			return
		}
	case "shipped":
		if order.Status != "processing" {
			c.JSON(http.StatusBadRequest, gin.H{"error": "Order harus berstatus processing sebelum shipped"})
			return
		}
	case "completed":
		if order.Status != "shipped" {
			c.JSON(http.StatusBadRequest, gin.H{"error": "Order harus berstatus shipped sebelum completed"})
			return
		}
	}

	order.Status = input.Status
	if err := config.DB.Save(&order).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update order"})
		return
	}

	// ✅ notif pelanggan: status berubah oleh petani
	helpers.CreateNotification(
		order.UserID,
		"order",
		"Status pesanan diperbarui",
		"Status pesanan kamu sekarang: "+order.Status,
	)

	c.JSON(http.StatusOK, gin.H{"message": "Status order berhasil diupdate", "data": order})
}

// GET MY ORDERS (Pelanggan)
func GetMyOrders(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang dapat melihat pesanan"})
		return
	}

	var orders []models.Order
	err := config.DB.
		Preload("User").
		Preload("Items").
		Preload("Items.Product").
		Preload("Shipment").
		Where("user_id = ?", userID).
		Order("created_at desc").
		Find(&orders).Error

	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data pesanan"})
		return
	}

	responses := make([]dto.OrderResponse, 0, len(orders))
	for _, o := range orders {
		responses = append(responses, mapOrderToDTO(o))
	}

	c.JSON(http.StatusOK, gin.H{"data": responses})
}

// GET ORDER DETAIL (admin/petani bisa lihat, pelanggan hanya miliknya)
func GetOrderDetail(c *gin.Context) {
	orderID := c.Param("id")
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	var order models.Order
	query := config.DB.
		Preload("User").
		Preload("Items").
		Preload("Items.Product")

	if role == "Pelanggan" {
		query = query.Where("id = ? AND user_id = ?", orderID, userID)
	} else {
		query = query.Where("id = ?", orderID)
	}

	if err := query.First(&order).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Pesanan tidak ditemukan"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": mapOrderToDTO(order)})
}
