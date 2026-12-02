package controllers

import (
	"net/http"
	"strconv"
	"strings"

	"ecommerce-backend/config"
	"ecommerce-backend/helpers"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
)

// Response DTO (biar output rapi, tidak kebanyakan field)

type orderMiniDTO struct {
	ID          uint   `json:"id"`
	UserID      uint   `json:"user_id"`
	Status      string `json:"status"`
	TotalHarga  int    `json:"total_harga"`
	AlamatKirim string `json:"alamat_kirim"`
}

type shipmentDTO struct {
	ID      uint         `json:"id"`
	OrderID uint         `json:"order_id"`
	Kurir   string       `json:"kurir"`
	Resi    string       `json:"resi"`
	Status  string       `json:"status"`
	Order   *orderMiniDTO `json:"order,omitempty"`
}

func toShipmentDTO(sh models.Shipment, includeOrder bool) shipmentDTO {
	dto := shipmentDTO{
		ID:      sh.ID,
		OrderID: sh.OrderID,
		Kurir:   sh.Kurir,
		Resi:    sh.Resi,
		Status:  sh.Status,
	}

	if includeOrder && sh.Order.ID != 0 {
		dto.Order = &orderMiniDTO{
			ID:          sh.Order.ID,
			UserID:      sh.Order.UserID,
			Status:      sh.Order.Status,
			TotalHarga:  sh.Order.TotalHarga,
			AlamatKirim: sh.Order.AlamatKirim,
		}
	}

	return dto
}

// helper: ambil shipment + order (preload) untuk response
func getShipmentWithOrderByID(id uint) (models.Shipment, error) {
	var sh models.Shipment
	err := config.DB.Preload("Order").First(&sh, id).Error
	return sh, err
}

// ADMIN: CREATE SHIPMENT
// route: POST /admin/shipments
func CreateShipment(c *gin.Context) {
	if c.GetString("role") != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Akses admin saja"})
		return
	}

	var input struct {
		OrderID uint   `json:"order_id" binding:"required"`
		Kurir   string `json:"kurir" binding:"required"`
		Resi    string `json:"resi" binding:"required"`
	}

	if err := c.ShouldBindJSON(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	input.Kurir = strings.TrimSpace(input.Kurir)
	input.Resi = strings.TrimSpace(input.Resi)
	if input.OrderID == 0 || input.Kurir == "" || input.Resi == "" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "order_id, kurir, dan resi wajib diisi"})
		return
	}

	// pastikan order ada
	var order models.Order
	if err := config.DB.First(&order, input.OrderID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}

	// ✅ hanya boleh buat shipment kalau order sudah PAID (sudah dibayar/admin approve)
	if strings.ToLower(order.Status) != "paid" {
		st := strings.ToLower(order.Status)
		ps := strings.ToLower(order.PaymentStatus)

		// ✅ boleh buat shipment kalau pembayaran sudah paid
		if ps != "paid" {
			c.JSON(http.StatusBadRequest, gin.H{"error": "Shipment hanya bisa dibuat jika payment_status = paid"})
			return
		}

		// (opsional) kalau status order belum paid, sinkronkan
		if st != "paid" {
			_ = config.DB.Model(&models.Order{}).Where("id = ?", order.ID).Update("status", "paid").Error
		}
	}

	// cegah shipment dobel
	var existing models.Shipment
	if err := config.DB.Where("order_id = ?", input.OrderID).First(&existing).Error; err == nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Shipment untuk order ini sudah dibuat"})
		return
	}

	// ✅ shipment baru = DIPROSES (menunggu petani)
	sh := models.Shipment{
		OrderID: input.OrderID,
		Kurir:   input.Kurir,
		Resi:    input.Resi,
		Status:  "diproses", // ✅ bukan "dikirim"
	}

	// ✅ buat shipment + update order status dalam 1 transaksi
	tx := config.DB.Begin()
	if err := tx.Create(&sh).Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membuat shipment"})
		return
	}

	// ✅ setelah shipment dibuat, order masuk status PROCESSING (sedang diproses petani)
	if err := tx.Model(&models.Order{}).
		Where("id = ?", input.OrderID).
		Update("status", "processing").Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update status order ke processing"})
		return
	}

	if err := tx.Commit().Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan transaksi"})
		return
	}

	// notif pelanggan: shipment dibuat (belum dikirim)
	helpers.CreateNotification(
		order.UserID,
		"shipment",
		"Pesanan diproses",
		"Pesanan kamu sedang diproses petani. Kurir: "+sh.Kurir+" | Resi: "+sh.Resi,
	)

	out, err := getShipmentWithOrderByID(sh.ID)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data shipment"})
		return
	}

	c.JSON(http.StatusCreated, gin.H{
		"message": "Shipment berhasil dibuat",
		"data":    toShipmentDTO(out, true),
	})
}


// ADMIN: UPDATE SHIPMENT STATUS
// route: PUT /admin/shipments/:id/status
func UpdateShipmentStatus(c *gin.Context) {
	if c.GetString("role") != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Akses admin saja"})
		return
	}

	id, err := strconv.Atoi(c.Param("id"))
	if err != nil || id <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "shipment_id tidak valid"})
		return
	}

	var input struct {
		Status string `json:"status" binding:"required"` // diproses | dikirim | sampai | gagal
	}
	if err := c.ShouldBindJSON(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Status wajib diisi"})
		return
	}

	status := strings.ToLower(strings.TrimSpace(input.Status))
	valid := map[string]bool{
		"diproses": true,
		"dikirim":  true,
		"sampai":   true,
		"gagal":    true,
	}
	if !valid[status] {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Status tidak valid (diproses/dikirim/sampai/gagal)"})
		return
	}

	var sh models.Shipment
	if err := config.DB.First(&sh, uint(id)).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Shipment tidak ditemukan"})
		return
	}

	// ✅ aturan flow: admin TIDAK mengubah ke "dikirim" (itu otomatis dari petani)
	if status == "dikirim" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Status 'dikirim' otomatis saat petani memproses. Admin hanya update ke 'sampai' atau 'gagal'."})
		return
	}

	// update status shipment
	sh.Status = status
	if err := config.DB.Save(&sh).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update shipment"})
		return
	}

	// ambil order untuk notif user + sync order status
	var order models.Order
	if err := config.DB.First(&order, sh.OrderID).Error; err == nil {
		switch status {
		case "diproses":
			helpers.CreateNotification(order.UserID, "shipment", "Pesanan diproses", "Pesanan kamu sedang diproses petani.")
			_ = config.DB.Model(&models.Order{}).Where("id = ?", sh.OrderID).Update("status", "processing").Error

		case "sampai":
			helpers.CreateNotification(order.UserID, "shipment", "Pesanan sampai", "Pesanan kamu sudah sampai. Terima kasih!")
			_ = config.DB.Model(&models.Order{}).Where("id = ?", sh.OrderID).Update("status", "completed").Error

		case "gagal":
			helpers.CreateNotification(order.UserID, "shipment", "Pengiriman gagal", "Pengiriman gagal. Silakan hubungi admin.")
			// Optional: kalau gagal mau cancel:
			// _ = config.DB.Model(&models.Order{}).Where("id = ?", sh.OrderID).Update("status", "cancelled").Error
		}
	}

	out, err := getShipmentWithOrderByID(sh.ID)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data shipment"})
		return
	}

	c.JSON(http.StatusOK, gin.H{
		"message": "Status shipment berhasil diupdate",
		"data":    toShipmentDTO(out, true),
	})
}

// ADMIN: GET ALL SHIPMENTS
// route: GET /admin/shipments
func GetAllShipments(c *gin.Context) {
	if c.GetString("role") != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Akses admin saja"})
		return
	}

	var shipments []models.Shipment
	q := config.DB.Preload("Order").Order("created_at desc")

	// optional filter: /admin/shipments?status=sampai
	if status := strings.TrimSpace(strings.ToLower(c.Query("status"))); status != "" {
		q = q.Where("status = ?", status)
	}

	if err := q.Find(&shipments).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data shipment"})
		return
	}

	resp := make([]shipmentDTO, 0, len(shipments))
	for _, sh := range shipments {
		resp = append(resp, toShipmentDTO(sh, true))
	}

	c.JSON(http.StatusOK, gin.H{"data": resp})
}

// USER: GET SHIPMENT BY ORDER ID
// route: GET /shipments/order/:order_id
func GetShipmentByOrder(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	orderID, err := strconv.Atoi(c.Param("order_id"))
	if err != nil || orderID <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "order_id tidak valid"})
		return
	}

	// pelanggan hanya boleh cek order miliknya
	if role == "Pelanggan" {
		var order models.Order
		if err := config.DB.First(&order, uint(orderID)).Error; err != nil {
			c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
			return
		}
		if order.UserID != userID {
			c.JSON(http.StatusForbidden, gin.H{"error": "Tidak boleh melihat shipment order orang lain"})
			return
		}
	}

	var sh models.Shipment
	if err := config.DB.Preload("Order").
		Where("order_id = ?", uint(orderID)).
		First(&sh).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Shipment belum dibuat untuk order ini"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": toShipmentDTO(sh, true)})
}

// USER: GET MY SHIPMENT HISTORY
// route: GET /shipments/my
func GetMyShipmentHistory(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang dapat melihat riwayat shipment"})
		return
	}

	var shipments []models.Shipment
	err := config.DB.
		Preload("Order").
		Joins("JOIN orders ON orders.id = shipments.order_id").
		Where("orders.user_id = ?", userID).
		Order("shipments.created_at desc").
		Find(&shipments).Error

	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil riwayat shipment"})
		return
	}

	resp := make([]shipmentDTO, 0, len(shipments))
	for _, sh := range shipments {
		resp = append(resp, toShipmentDTO(sh, true))
	}

	c.JSON(http.StatusOK, gin.H{"data": resp})
}

// USER: GET SHIPMENT DETAIL BY ID
// route: GET /shipments/:id
func GetShipmentDetail(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	id, err := strconv.Atoi(c.Param("id"))
	if err != nil || id <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "shipment_id tidak valid"})
		return
	}

	var sh models.Shipment
	if err := config.DB.Preload("Order").First(&sh, uint(id)).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Shipment tidak ditemukan"})
		return
	}

	// pelanggan hanya boleh lihat shipment miliknya
	if role == "Pelanggan" {
		// Order sudah di-preload, jadi cukup cek UserID
		if sh.Order.ID == 0 {
			c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
			return
		}
		if sh.Order.UserID != userID {
			c.JSON(http.StatusForbidden, gin.H{"error": "Tidak boleh melihat shipment orang lain"})
			return
		}
	}

	c.JSON(http.StatusOK, gin.H{"data": toShipmentDTO(sh, true)})
}
