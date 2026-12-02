package controllers

import (
	"net/http"
	"strconv"
	"strings"

	"ecommerce-backend/config"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
	"gorm.io/gorm"
)

// helper pagination
func parsePageLimit(c *gin.Context, defLimit, maxLimit int) (page, limit, offset int) {
	pageStr := c.Query("page")
	limitStr := c.Query("limit")

	page = 1
	limit = defLimit

	if p, err := strconv.Atoi(pageStr); err == nil && p > 0 {
		page = p
	}
	if l, err := strconv.Atoi(limitStr); err == nil && l > 0 {
		limit = l
	}
	if limit > maxLimit {
		limit = maxLimit
	}

	offset = (page - 1) * limit
	return
}

// ✅ GET /petani/products?page=&limit=&q=&kategori=
func GetMyProducts(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")
	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya petani yang boleh mengakses"})
		return
	}

	page, limit, offset := parsePageLimit(c, 10, 100)
	q := strings.TrimSpace(c.Query("q"))           // search nama
	kategori := strings.TrimSpace(c.Query("kategori")) // filter kategori (opsional)

	db := config.DB.Model(&models.Product{}).
		Where("user_id = ?", userID)

	// optional search by nama
	if q != "" {
		db = db.Where("nama LIKE ?", "%"+q+"%")
	}
	// optional filter kategori
	if kategori != "" {
		db = db.Where("kategori = ?", kategori)
	}

	// total count untuk pagination
	var total int64
	if err := db.Count(&total).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menghitung produk"})
		return
	}

	// ambil data
	var products []models.Product
	query := db.
		Order("created_at desc").
		Limit(limit).
		Offset(offset)

	// OPTIONAL: kalau mau preload kualitas (jika ada relasi ProductQuality)
	// query = query.Preload("Quality")

	if err := query.Find(&products).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil produk"})
		return
	}

	populateProductsSold(products)

	c.JSON(http.StatusOK, gin.H{
		"meta": gin.H{
			"page":  page,
			"limit": limit,
			"total": total,
		},
		"data": products,
	})
}

// ✅ GET /petani/products/:id (detail produk milik petani)
func GetMyProductByID(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")
	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya petani yang boleh mengakses"})
		return
	}

	id, err := strconv.Atoi(c.Param("id"))
	if err != nil || id <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "product_id tidak valid"})
		return
	}

	var product models.Product
	q := config.DB.Where("id = ? AND user_id = ?", uint(id), userID)

	// OPTIONAL: preload kualitas (kalau ada)
	// q = q.Preload("Quality")

	if err := q.First(&product).Error; err != nil {
		if err == gorm.ErrRecordNotFound {
			c.JSON(http.StatusNotFound, gin.H{"error": "Produk tidak ditemukan atau bukan milikmu"})
			return
		}
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil detail produk"})
		return
	}

	populateProductSold(&product)

	c.JSON(http.StatusOK, gin.H{"data": product})
}
