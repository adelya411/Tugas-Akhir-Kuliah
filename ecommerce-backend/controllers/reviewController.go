package controllers

import (
	"net/http"
	"strconv"
	"strings"
	"time"

	"ecommerce-backend/config"
	"ecommerce-backend/models"
	"ecommerce-backend/services"

	"github.com/gin-gonic/gin"
	"gorm.io/gorm"
)

// helper: hitung ulang agregat rating produk (pakai tx yang sama)
func recomputeProductRatingTx(tx *gorm.DB, productID uint) error {
	type Agg struct {
		Avg   float64
		Count int64
	}

	var agg Agg
	if err := tx.Model(&models.Review{}).
		Select("AVG(rating) as avg, COUNT(*) as count").
		Where("product_id = ?", productID).
		Scan(&agg).Error; err != nil {
		return err
	}

	return tx.Model(&models.Product{}).
		Where("id = ?", productID).
		Updates(map[string]any{
			"avg_rating":   agg.Avg,
			"total_review": agg.Count,
		}).Error
}

// optional: pastikan user pernah beli produk itu
func userHasPurchasedProduct(userID, productID uint) (bool, error) {
	var count int64
	err := config.DB.Model(&models.OrderItem{}).
		Joins("JOIN orders ON orders.id = order_items.order_id").
		Where("orders.user_id = ? AND order_items.product_id = ? AND orders.status IN ?",
			userID, productID, []string{"paid", "processing", "shipped", "completed"}).
		Count(&count).Error
	return count > 0, err
}

// helper: ambil order_id terbaru yang valid untuk user + product
func findPurchasedOrderID(userID, productID uint) (uint, bool, error) {
	type Row struct {
		OrderID uint
	}

	var row Row
	err := config.DB.
		Model(&models.OrderItem{}).
		Select("order_items.order_id as order_id").
		Joins("JOIN orders ON orders.id = order_items.order_id").
		Where(
			"orders.user_id = ? AND order_items.product_id = ? AND orders.status IN ?",
			userID, productID, []string{"paid", "processing", "shipped", "completed"},
		).
		Order("orders.created_at desc").
		Limit(1).
		Scan(&row).Error

	if err != nil {
		return 0, false, err
	}
	if row.OrderID == 0 {
		return 0, false, nil
	}
	return row.OrderID, true, nil
}

// DTO response review (rapi)
type ReviewDTO struct {
	ID          uint      `json:"id"`
	UserID      uint      `json:"user_id"`
	ProductID   uint      `json:"product_id"`
	OrderID     uint      `json:"order_id"`
	Rating      int       `json:"rating"`
	Komentar    string    `json:"komentar,omitempty"`
	EditedCount int       `json:"edited_count"`
	CreatedAt   time.Time `json:"created_at"`
	UpdatedAt   time.Time `json:"updated_at"`
}

func toReviewDTO(r models.Review) ReviewDTO {
	return ReviewDTO{
		ID:          r.ID,
		UserID:      r.UserID,
		ProductID:   r.ProductID,
		OrderID:     r.OrderID,
		Rating:      r.Rating,
		Komentar:    r.Komentar,
		EditedCount: r.EditedCount,
		CreatedAt:   r.CreatedAt,
		UpdatedAt:   r.UpdatedAt,
	}
}

// CREATE REVIEW
func CreateReview(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang boleh memberi review"})
		return
	}

	var input struct {
		ProductID uint   `json:"product_id" binding:"required"`
		Rating    int    `json:"rating" binding:"required"`
		Komentar  string `json:"komentar"`

		Warna      string `json:"warna" binding:"required"`
		Tekstur    string `json:"tekstur" binding:"required"`
		Aroma      string `json:"aroma" binding:"required"`
		Ukuran     string `json:"ukuran" binding:"required"`
		Kerusakan  string `json:"kerusakan" binding:"required"`
		UmurSimpan string `json:"umur_simpan" binding:"required"`
	}
	if err := c.ShouldBindJSON(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}
	if input.Rating < 1 || input.Rating > 5 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Rating harus 1 sampai 5"})
		return
	}
	input.Komentar = strings.TrimSpace(input.Komentar)

	warna, err := services.CertaintyValue(input.Warna)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "warna: " + err.Error(),
		})
		return
	}

	tekstur, err := services.CertaintyValue(input.Tekstur)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "tekstur: " + err.Error(),
		})
		return
	}

	aroma, err := services.CertaintyValue(input.Aroma)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "aroma: " + err.Error(),
		})
		return
	}

	ukuran, err := services.CertaintyValue(input.Ukuran)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "ukuran: " + err.Error(),
		})
		return
	}

	kerusakan, err := services.CertaintyValue(input.Kerusakan)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "kerusakan: " + err.Error(),
		})
		return
	}

	umurSimpan, err := services.CertaintyValue(input.UmurSimpan)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "umur_simpan: " + err.Error(),
		})
		return
	}

	// cek produk ada
	var product models.Product
	if err := config.DB.First(&product, input.ProductID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Produk tidak ditemukan"})
		return
	}

	// wajib pernah beli -> ambil order_id
	orderID, ok, err := findPurchasedOrderID(userID, input.ProductID)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal validasi pembelian"})
		return
	}
	if !ok {
		c.JSON(http.StatusForbidden, gin.H{"error": "Kamu harus membeli produk ini sebelum memberi review"})
		return
	}

	// cegah review ganda per user+product
	var existing models.Review
	if err := config.DB.Where("user_id = ? AND product_id = ?", userID, input.ProductID).
		First(&existing).Error; err == nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Kamu sudah pernah memberi review untuk produk ini"})
		return
	}

	review := models.Review{
		UserID:    userID,
		ProductID: input.ProductID,
		OrderID:   orderID, // ✅ FIX utama
		Rating:    input.Rating,
		Komentar:  input.Komentar,
	}

	tx := config.DB.Begin()
	defer func() { if r := recover(); r != nil { tx.Rollback() } }()

	if err := tx.Create(&review).Error; err != nil {
		tx.Rollback()
		// biar gampang debug kalau ada error DB lain
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan review"})
		return
	}

	customerQuality := models.ProductCustomerQuality{
		ReviewID:  review.ID,
		ProductID: input.ProductID,
		UserID:    userID,

		Warna:      warna,
		Tekstur:    tekstur,
		Aroma:      aroma,
		Ukuran:     ukuran,
		Kerusakan:  kerusakan,
		UmurSimpan: umurSimpan,
	}

	if err := tx.Create(&customerQuality).Error; err != nil {
		tx.Rollback()

		c.JSON(http.StatusInternalServerError, gin.H{
			"error": "Gagal menyimpan penilaian kualitas customer",
		})
		return
	}

	if err := recomputeProductRatingTx(tx, input.ProductID); err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update rating produk"})
		return
	}

	finalCF, err := services.RecalculateProductFinalCF(
		tx,
		input.ProductID,
	)

	if err != nil {
		tx.Rollback()

		c.JSON(http.StatusInternalServerError, gin.H{
			"error": "Gagal menghitung CF produk",
		})
		return
	}

	if err := tx.Commit().Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan transaksi review"})
		return
	}

	c.JSON(http.StatusCreated, gin.H{
		"message": "Review berhasil dibuat",
		"data": gin.H{
			"review": toReviewDTO(review),

			"cf": gin.H{
				"petani":     finalCF.CFPetani,
				"pelanggan":  finalCF.CFPelanggan,
				"final":      finalCF.CFFinal,
				"kategori":   finalCF.Kategori,
			},
		},
	})
}

// UPDATE REVIEW (hanya pemilik + batas edit)
func UpdateReview(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang boleh mengubah review"})
		return
	}

	reviewID := c.Param("id")

	var input struct {
		Rating   int    `json:"rating" binding:"required"`
		Komentar string `json:"komentar"`

		Warna      string `json:"warna" binding:"required"`
		Tekstur    string `json:"tekstur" binding:"required"`
		Aroma      string `json:"aroma" binding:"required"`
		Ukuran     string `json:"ukuran" binding:"required"`
		Kerusakan  string `json:"kerusakan" binding:"required"`
		UmurSimpan string `json:"umur_simpan" binding:"required"`
	}
	if err := c.ShouldBindJSON(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}
	if input.Rating < 1 || input.Rating > 5 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Rating harus 1 sampai 5"})
		return
	}
	input.Komentar = strings.TrimSpace(input.Komentar)

	warna, err := services.CertaintyValue(input.Warna)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "warna: " + err.Error(),
		})
		return
	}

	tekstur, err := services.CertaintyValue(input.Tekstur)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "tekstur: " + err.Error(),
		})
		return
	}

	aroma, err := services.CertaintyValue(input.Aroma)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "aroma: " + err.Error(),
		})
		return
	}

	ukuran, err := services.CertaintyValue(input.Ukuran)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "ukuran: " + err.Error(),
		})
		return
	}

	kerusakan, err := services.CertaintyValue(input.Kerusakan)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "kerusakan: " + err.Error(),
		})
		return
	}

	umurSimpan, err := services.CertaintyValue(input.UmurSimpan)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{
			"error": "umur_simpan: " + err.Error(),
		})
		return
	}
	var review models.Review
	if err := config.DB.First(&review, reviewID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Review tidak ditemukan"})
		return
	}
	if review.UserID != userID {
		c.JSON(http.StatusForbidden, gin.H{"error": "Tidak boleh mengubah review orang lain"})
		return
	}

	// ✅ batas edit (misal max 1x)
	if review.EditedCount >= 1 {
		c.JSON(http.StatusForbidden, gin.H{"error": "Review hanya boleh diedit 1 kali"})
		return
	}

	review.Rating = input.Rating
	review.Komentar = input.Komentar
	review.EditedCount += 1

	tx := config.DB.Begin()
	defer func() { if r := recover(); r != nil { tx.Rollback() } }()

	var customerQuality models.ProductCustomerQuality

	if err := tx.
		Where("review_id = ?", review.ID).
		First(&customerQuality).Error; err != nil {

		tx.Rollback()

		c.JSON(http.StatusNotFound, gin.H{
			"error": "Data penilaian kualitas customer tidak ditemukan",
		})
		return
	}

	if err := tx.Save(&review).Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update review"})
		return
	}

	customerQuality.Warna = warna
	customerQuality.Tekstur = tekstur
	customerQuality.Aroma = aroma
	customerQuality.Ukuran = ukuran
	customerQuality.Kerusakan = kerusakan
	customerQuality.UmurSimpan = umurSimpan

	if err := tx.Save(&customerQuality).Error; err != nil {
		tx.Rollback()

		c.JSON(http.StatusInternalServerError, gin.H{
			"error": "Gagal update penilaian kualitas customer",
		})
		return
	}

	if err := recomputeProductRatingTx(tx, review.ProductID); err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update rating produk"})
		return
	}

	finalCF, err := services.RecalculateProductFinalCF(
		tx,
		review.ProductID,
	)

	if err != nil {
		tx.Rollback()

		c.JSON(http.StatusInternalServerError, gin.H{
			"error": "Gagal menghitung ulang CF produk",
		})
		return
	}

	if err := tx.Commit().Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan transaksi review"})
		return
	}

	c.JSON(http.StatusCreated, gin.H{
		"message": "Review berhasil dibuat",
		"data": gin.H{
			"review": toReviewDTO(review),

			"cf": gin.H{
				"petani":     finalCF.CFPetani,
				"pelanggan":  finalCF.CFPelanggan,
				"final":      finalCF.CFFinal,
				"kategori":   finalCF.Kategori,
			},
		},
	})
}

// DELETE REVIEW (hanya pemilik)
func DeleteReview(c *gin.Context) {
	userID := c.GetUint("user_id")
	role := c.GetString("role")

	if role != "Pelanggan" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Hanya pelanggan yang boleh menghapus review"})
		return
	}

	reviewID := c.Param("id")

	var review models.Review
	if err := config.DB.First(&review, reviewID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Review tidak ditemukan"})
		return
	}
	if review.UserID != userID {
		c.JSON(http.StatusForbidden, gin.H{"error": "Tidak boleh menghapus review orang lain"})
		return
	}

	tx := config.DB.Begin()
	defer func() {
		if r := recover(); r != nil {
			tx.Rollback()
		}
	}()

	if err := tx.
	Where("review_id = ?", review.ID).
	Delete(&models.ProductCustomerQuality{}).Error; err != nil {

		tx.Rollback()

		c.JSON(http.StatusInternalServerError, gin.H{
			"error": "Gagal menghapus penilaian kualitas customer",
		})
		return
	}

	if err := tx.Delete(&review).Error; err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menghapus review"})
		return
	}

	if err := recomputeProductRatingTx(tx, review.ProductID); err != nil {
		tx.Rollback()
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update rating produk"})
		return
	}

	_, err := services.RecalculateProductFinalCF(
		tx,
		review.ProductID,
	)

	if err != nil {
		tx.Rollback()

		c.JSON(http.StatusInternalServerError, gin.H{
			"error": "Gagal menghitung ulang CF produk",
		})
		return
	}

	if err := tx.Commit().Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan transaksi review"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"message": "Review berhasil dihapus"})
}

// GET REVIEWS BY PRODUCT (PUBLIC)
// route: GET /products/:id/reviews
func GetReviewsByProduct(c *gin.Context) {
	// product_id dari URL
	idStr := c.Param("id")
	pid, err := strconv.Atoi(idStr)
	if err != nil || pid <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "product_id tidak valid"})
		return
	}

	// pastikan produk ada
	var product models.Product
	if err := config.DB.First(&product, uint(pid)).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Produk tidak ditemukan"})
		return
	}

	// response public (tanpa data sensitif)
	type ReviewPublic struct {
		ID        uint      `json:"id"`
		UserID    uint      `json:"user_id"`
		UserName  string    `json:"user_name"`
		Rating    int       `json:"rating"`
		Komentar  string    `json:"komentar"`
		CreatedAt time.Time `json:"created_at"`
	}

	var rows []ReviewPublic
	if err := config.DB.
		Model(&models.Review{}).
		Select(`
			reviews.id,
			reviews.user_id,
			users.nama_lengkap as user_name,
			reviews.rating,
			reviews.komentar,
			reviews.created_at
		`).
		Joins("JOIN users ON users.id = reviews.user_id").
		Where("reviews.product_id = ?", uint(pid)).
		Order("reviews.created_at desc").
		Scan(&rows).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil review"})
		return
	}

	// ringkasan
	type Agg struct {
		Avg   float64 `json:"avg_rating"`
		Count int64   `json:"total_review"`
	}

	var agg Agg
	if err := config.DB.
		Model(&models.Review{}).
		Select("COALESCE(AVG(rating),0) as avg, COUNT(*) as count").
		Where("product_id = ?", uint(pid)).
		Scan(&agg).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menghitung ringkasan review"})
		return
	}

	// optional: bulatkan 2 digit supaya konsisten
	agg.Avg = float64(int(agg.Avg*100)) / 100

	c.JSON(http.StatusOK, gin.H{
		"data": rows,
		"summary": gin.H{
			"avg_rating":   agg.Avg,
			"total_review": agg.Count,
		},
	})
}
