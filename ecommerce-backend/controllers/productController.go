package controllers

import (
	"fmt"
	"net/http"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"time"

	"ecommerce-backend/config"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
)

// helper validasi ekstensi foto
func isAllowedImageExt(filename string) bool {
	ext := strings.ToLower(filepath.Ext(filename))
	allowed := map[string]bool{".jpg": true, ".jpeg": true, ".png": true, ".webp": true}
	return allowed[ext]
}

// CREATE PRODUCT (Petani)
func CreateProduct(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya petani yang boleh membuat produk"})
		return
	}

	var input struct {
		Nama      string `form:"nama" binding:"required"`
		Deskripsi string `form:"deskripsi" binding:"required"`
		Kategori  string `form:"kategori" binding:"required"`
		Harga     int    `form:"harga" binding:"required"`
		Stok      int    `form:"stok" binding:"required"`
	}

	if err := c.ShouldBind(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid: " + err.Error()})
		return
	}

	if input.Harga <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Harga harus lebih dari 0"})
		return
	}
	if input.Stok < 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Stok tidak boleh negatif"})
		return
	}

	// upload foto (wajib)
	file, err := c.FormFile("foto_produk")
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Foto produk wajib diupload (field: foto_produk)"})
		return
	}
	if !isAllowedImageExt(file.Filename) {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Format foto harus jpg/jpeg/png/webp"})
		return
	}

	// pastikan folder ada
	if err := os.MkdirAll("uploads/products", os.ModePerm); err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyiapkan folder upload"})
		return
	}

	filename := fmt.Sprintf("%d_%s", time.Now().Unix(), filepath.Base(file.Filename))
	savePath := filepath.Join("uploads/products", filename)

	if err := c.SaveUploadedFile(file, savePath); err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan foto"})
		return
	}

	product := models.Product{
		UserID:     userID,
		Nama:       input.Nama,
		Deskripsi:  input.Deskripsi,
		Kategori:   input.Kategori,
		Harga:      input.Harga,
		Stok:       input.Stok,
		FotoProduk: savePath, // ✅ simpan path yang konsisten
	}

	if err := config.DB.Create(&product).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membuat produk"})
		return
	}

	c.JSON(http.StatusCreated, gin.H{
		"message": "Produk berhasil dibuat",
		"data":    product,
	})
}

func populateProductsSold(products []models.Product) {
	if len(products) == 0 {
		return
	}
	productIDs := make([]uint, len(products))
	for i, p := range products {
		productIDs[i] = p.ID
	}

	type SoldResult struct {
		ProductID uint `gorm:"column:product_id"`
		TotalSold int  `gorm:"column:total_sold"`
	}
	var results []SoldResult

	config.DB.Model(&models.OrderItem{}).
		Joins("join orders on orders.id = order_items.order_id").
		Where("order_items.product_id IN ? AND orders.status IN ?", productIDs, []string{"paid", "processing", "shipped", "completed"}).
		Select("order_items.product_id, COALESCE(SUM(order_items.jumlah), 0) as total_sold").
		Group("order_items.product_id").
		Scan(&results)

	soldMap := make(map[uint]int)
	for _, r := range results {
		soldMap[r.ProductID] = r.TotalSold
	}

	for i := range products {
		products[i].Terjual = soldMap[products[i].ID]
	}
}

func populateProductSold(product *models.Product) {
	var sold int64
	config.DB.Model(&models.OrderItem{}).
		Joins("join orders on orders.id = order_items.order_id").
		Where("order_items.product_id = ? AND orders.status IN ?", product.ID, []string{"paid", "processing", "shipped", "completed"}).
		Select("COALESCE(SUM(order_items.jumlah), 0)").
		Row().Scan(&sold)
	product.Terjual = int(sold)
}

// GET ALL PRODUCTS (Public)
func GetProducts(c *gin.Context) {
	var products []models.Product

	// optional: filter kategori
	q := config.DB.Model(&models.Product{})

	if kategori := c.Query("kategori"); kategori != "" {
		q = q.Where("kategori = ?", kategori)
	}

	// optional: search by nama
	if search := strings.TrimSpace(c.Query("search")); search != "" {
		q = q.Where("nama LIKE ?", "%"+search+"%")
	}

	if err := q.Order("created_at desc").Find(&products).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data produk"})
		return
	}

	populateProductsSold(products)

	c.JSON(http.StatusOK, gin.H{"data": products})
}

// GET PRODUCT BY ID (Public)
func GetProductByID(c *gin.Context) {
	id, err := strconv.Atoi(c.Param("id"))
	if err != nil || id <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "ID produk tidak valid"})
		return
	}

	var product models.Product
	if err := config.DB.First(&product, uint(id)).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Produk tidak ditemukan"})
		return
	}

	populateProductSold(&product)

	c.JSON(http.StatusOK, gin.H{"data": product})
}

// UPDATE PRODUCT (Petani, hanya milik sendiri)
func UpdateProduct(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Akses petani saja"})
		return
	}

	id, err := strconv.Atoi(c.Param("id"))
	if err != nil || id <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "ID produk tidak valid"})
		return
	}

	var product models.Product
	if err := config.DB.First(&product, uint(id)).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Produk tidak ditemukan"})
		return
	}

	// cek ownership
	if product.UserID != userID {
		c.JSON(http.StatusForbidden, gin.H{"error": "Kamu tidak berhak mengubah produk ini"})
		return
	}

	var input struct {
		Nama      string `form:"nama"`
		Deskripsi string `form:"deskripsi"`
		Kategori  string `form:"kategori"`
		Harga     *int   `form:"harga"` // pointer agar 0 bisa dibedakan
		Stok      *int   `form:"stok"`
	}

	if err := c.ShouldBind(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid: " + err.Error()})
		return
	}

	updateData := map[string]any{}

	if strings.TrimSpace(input.Nama) != "" {
		updateData["nama"] = strings.TrimSpace(input.Nama)
	}
	if strings.TrimSpace(input.Deskripsi) != "" {
		updateData["deskripsi"] = strings.TrimSpace(input.Deskripsi)
	}
	if strings.TrimSpace(input.Kategori) != "" {
		updateData["kategori"] = strings.TrimSpace(input.Kategori)
	}
	if input.Harga != nil {
		if *input.Harga <= 0 {
			c.JSON(http.StatusBadRequest, gin.H{"error": "Harga harus lebih dari 0"})
			return
		}
		updateData["harga"] = *input.Harga
	}
	if input.Stok != nil {
		if *input.Stok < 0 {
			c.JSON(http.StatusBadRequest, gin.H{"error": "Stok tidak boleh negatif"})
			return
		}
		updateData["stok"] = *input.Stok
	}

	// foto opsional (gunakan field yang konsisten: foto_produk)
	file, errFile := c.FormFile("foto_produk")
	if errFile == nil {
		if !isAllowedImageExt(file.Filename) {
			c.JSON(http.StatusBadRequest, gin.H{"error": "Format foto harus jpg/jpeg/png/webp"})
			return
		}
		if err := os.MkdirAll("uploads/products", os.ModePerm); err != nil {
			c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyiapkan folder upload"})
			return
		}

		filename := fmt.Sprintf("%d_%s", time.Now().Unix(), filepath.Base(file.Filename))
		savePath := filepath.Join("uploads/products", filename)

		if err := c.SaveUploadedFile(file, savePath); err != nil {
			c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan foto"})
			return
		}
		updateData["foto_produk"] = savePath
	}

	if len(updateData) == 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Tidak ada data untuk diupdate"})
		return
	}

	if err := config.DB.Model(&product).Updates(updateData).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update produk"})
		return
	}

	// reload agar response up-to-date
	if err := config.DB.First(&product, product.ID).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data terbaru"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"message": "Produk berhasil diupdate", "data": product})
}

// DELETE PRODUCT (Petani, hanya milik sendiri)
func DeleteProduct(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Petani" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Akses petani saja"})
		return
	}

	id, err := strconv.Atoi(c.Param("id"))
	if err != nil || id <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "ID produk tidak valid"})
		return
	}

	var product models.Product
	if err := config.DB.First(&product, uint(id)).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Produk tidak ditemukan"})
		return
	}

	// cek ownership
	if product.UserID != userID {
		c.JSON(http.StatusForbidden, gin.H{"error": "Kamu tidak berhak menghapus produk ini"})
		return
	}

	if err := config.DB.Delete(&product).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menghapus produk"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"message": "Produk berhasil dihapus"})
}
