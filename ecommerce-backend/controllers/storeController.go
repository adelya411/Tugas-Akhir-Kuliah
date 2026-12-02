package controllers

import (
	"net/http"
	"strings"

	"ecommerce-backend/config"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
	"github.com/gin-gonic/gin/binding"
)

// =========================
// REQUEST
// =========================

type StoreUpsertRequest struct {
	NamaToko       string `form:"nama_toko" binding:"required"`
	JamOperasional string `form:"jam_operasional" binding:"required"`
}

// =========================
// RESPONSE DTO
// =========================

type StoreResponse struct {
	ID             uint   `json:"id"`
	NamaToko       string `json:"nama_toko"`
	JamOperasional string `json:"jam_operasional"`

	Owner struct {
		ID        uint   `json:"id"`
		Nama      string `json:"nama"`
		Alamat    string `json:"alamat"`
		NoTelepon string `json:"no_telepon"`
	} `json:"owner"`
}

func mapStoreToResponse(store models.Store) StoreResponse {
	res := StoreResponse{
		ID:             store.ID,
		NamaToko:       store.NamaToko,
		JamOperasional: store.JamOperasional,
	}

	// store.Owner harus di-Preload
	res.Owner.ID = store.Owner.ID
	res.Owner.Nama = store.Owner.NamaLengkap
	res.Owner.Alamat = store.Owner.Alamat
	res.Owner.NoTelepon = store.Owner.NoTelepon

	return res
}

// =========================
// PETANI (PRIVATE)
// GET  /auth/stores/me
// POST /auth/stores/me
// PUT  /auth/stores/me
// =========================

func GetMyStore(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya Petani yang boleh mengakses toko"})
		return
	}

	var store models.Store
	if err := config.DB.Preload("Owner").
		Where("owner_id = ?", userID).
		First(&store).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Toko belum dibuat"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": mapStoreToResponse(store)})
}

func CreateMyStore(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya Petani yang boleh membuat toko"})
		return
	}

	// cek apakah sudah punya toko (1 petani 1 toko)
	var existing models.Store
	if err := config.DB.Where("owner_id = ?", userID).First(&existing).Error; err == nil {
		c.JSON(http.StatusConflict, gin.H{"error": "Toko sudah ada, silakan edit"})
		return
	}

	var req StoreUpsertRequest
	if err := c.ShouldBindWith(&req, binding.Form); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	store := models.Store{
		OwnerID:        userID,
		NamaToko:       strings.TrimSpace(req.NamaToko),
		JamOperasional: strings.TrimSpace(req.JamOperasional),
	}

	if store.NamaToko == "" || store.JamOperasional == "" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "nama_toko dan jam_operasional wajib diisi"})
		return
	}

	if err := config.DB.Create(&store).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{
			"error":   "Gagal membuat toko",
			"details": err.Error(),
		})
		return
	}

	// ambil ulang + preload owner untuk response rapi
	if err := config.DB.Preload("Owner").First(&store, store.ID).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data toko"})
		return
	}

	c.JSON(http.StatusCreated, gin.H{
		"message": "Toko berhasil dibuat",
		"data":    mapStoreToResponse(store),
	})
}

func UpdateMyStore(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya Petani yang boleh mengubah toko"})
		return
	}

	var store models.Store
	if err := config.DB.Where("owner_id = ?", userID).First(&store).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Toko belum dibuat"})
		return
	}

	var req StoreUpsertRequest
	if err := c.ShouldBindWith(&req, binding.Form); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	store.NamaToko = strings.TrimSpace(req.NamaToko)
	store.JamOperasional = strings.TrimSpace(req.JamOperasional)

	if store.NamaToko == "" || store.JamOperasional == "" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "nama_toko dan jam_operasional wajib diisi"})
		return
	}

	if err := config.DB.Save(&store).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{
			"error":   "Gagal update toko",
			"details": err.Error(),
		})
		return
	}

	// ambil ulang + preload owner untuk response rapi
	if err := config.DB.Preload("Owner").First(&store, store.ID).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data toko"})
		return
	}

	c.JSON(http.StatusOK, gin.H{
		"message": "Toko berhasil diperbarui",
		"data":    mapStoreToResponse(store),
	})
}

// =========================
// PUBLIC (PELANGGAN)
// GET /stores
// GET /stores/:id
// =========================

func GetStorePublic(c *gin.Context) {
	id := c.Param("id")

	var store models.Store
	if err := config.DB.Preload("Owner").First(&store, id).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Toko tidak ditemukan"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": mapStoreToResponse(store)})
}

func ListStoresPublic(c *gin.Context) {
	var stores []models.Store
	if err := config.DB.Preload("Owner").
		Order("created_at desc").
		Find(&stores).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data toko"})
		return
	}

	result := make([]StoreResponse, 0, len(stores))
	for _, s := range stores {
		result = append(result, mapStoreToResponse(s))
	}

	c.JSON(http.StatusOK, gin.H{"data": result})
}
