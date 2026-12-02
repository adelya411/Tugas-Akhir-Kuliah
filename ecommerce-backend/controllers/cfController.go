package controllers

import (
	"net/http"
	"sort"
	"strconv"

	"ecommerce-backend/config"
	"ecommerce-backend/models"
	"ecommerce-backend/services"

	"github.com/gin-gonic/gin"
)

type ProductCFResult struct {
	ID          uint    `json:"id"`
	Nama        string  `json:"nama"`
	Kategori    string  `json:"kategori,omitempty"`
	Harga       int     `json:"harga,omitempty"`
	AvgRating   float64 `json:"avg_rating,omitempty"`
	TotalReview int     `json:"total_review,omitempty"`
	CF          float64 `json:"cf"`
}

type UserCFResult struct {
	ID   uint    `json:"id"`
	Nama string  `json:"nama"`
	CF   float64 `json:"cf"`
}

type APIResponse struct {
	Message string      `json:"message"`
	Data    interface{} `json:"data,omitempty"`
}

type productCFDTO struct {
	ID       uint    `json:"id"`
	Nama     string  `json:"nama"`
	Harga    int     `json:"harga"`
	Foto     string  `json:"foto"`
	SellerID uint    `json:"seller_id"`
	CF       float64 `json:"cf"`
	Kategori string  `json:"kategori"`
}


// helper: ambil query limit dengan default & batas aman
func getLimit(c *gin.Context, def int, max int) int {
	limitStr := c.Query("limit")
	if limitStr == "" {
		return def
	}
	n, err := strconv.Atoi(limitStr)
	if err != nil || n <= 0 {
		return def
	}
	if n > max {
		return max
	}
	return n
}

// helper: cari max harga dari list produk biar normalize harga lebih realistis
func maxProductPrice(products []models.Product, fallback int) float64 {
	max := float64(fallback)
	for _, p := range products {
		if float64(p.Harga) > max {
			max = float64(p.Harga)
		}
	}
	if max <= 0 {
		return float64(fallback)
	}
	return max
}

func defaultRecommendationWeights() map[string]float64 {
  return map[string]float64{
    "kategori":     0.25,
    "harga":        0.20,
    "rating":       0.20,
    "total_review": 0.15,
    "stok":         0.10,
    "quality":      0.10, // kalau kamu pakai kualitas; kalau tidak, boleh 0
  }
}

// Rekomendasi Produk (Pelanggan)
func GetProductRecommendations(c *gin.Context) {
	limit := getLimit(c, 10, 100)
	preferredCategory := c.Query("kategori") // opsional

	var products []models.Product
	if err := config.DB.Find(&products).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil produk"})
		return
	}
	if len(products) == 0 {
		c.JSON(http.StatusOK, gin.H{"data": []ProductCFResult{}})
		return
	}

	weights, err := services.GetWeightsMap("recommendation")
	if err != nil {
		// fallback default, bukan 400
		weights = defaultRecommendationWeights()
	}

	// normalize dinamis biar realistis
	maxPrice := maxProductPrice(products, 1000)
	maxReview := maxProductReview(products, 50) // fallback aman (jangan 0)

	in := services.RecommendationInput{
		PreferredCategory: preferredCategory,
		MaxPrice:          maxPrice,
		MaxReview:         maxReview,
	}

	results := make([]ProductCFResult, 0, len(products))
	for _, p := range products {
		cf := services.CalculateRecommendationCF(p, weights, in)
		results = append(results, ProductCFResult{
			ID:          p.ID,
			Nama:        p.Nama,
			Kategori:    p.Kategori,
			Harga:       p.Harga,
			AvgRating:   p.AvgRating,
			TotalReview: p.TotalReview,
			CF:          cf,
		})
	}

	sort.Slice(results, func(i, j int) bool {
		return results[i].CF > results[j].CF
	})

	if limit > len(results) {
		limit = len(results)
	}

	c.JSON(http.StatusOK, gin.H{"data": results[:limit]})
}


// Penilaian Petani
func GetPetaniRanking(c *gin.Context) {
	limit := getLimit(c, 20, 100)

	var users []models.User
	if err := config.DB.Where("jenis_pengguna = ?", "Petani").Find(&users).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil data petani"})
		return
	}

	results := make([]UserCFResult, 0, len(users))

	for _, u := range users {
		var products []models.Product
		if err := config.DB.Where("user_id = ?", u.ID).Find(&products).Error; err != nil {
			continue
		}
		if len(products) == 0 {
			continue
		}

		totalRating := 0.0
		totalReview := 0

		for _, p := range products {
			totalRating += p.AvgRating
			totalReview += p.TotalReview
		}

		avgRating := totalRating / float64(len(products))

		ratingScore := services.Normalize(avgRating, 5)
		productScore := services.Normalize(float64(len(products)), 20)
		reviewScore := services.Normalize(float64(totalReview), 100)

		factors := []services.Factor{
			{Value: ratingScore, Weight: 0.5},
			{Value: productScore, Weight: 0.3},
			{Value: reviewScore, Weight: 0.2},
		}

		cf := services.CombineCF(factors)

		results = append(results, UserCFResult{
			ID:   u.ID,
			Nama: u.NamaLengkap,
			CF:   cf,
		})
	}

	sort.Slice(results, func(i, j int) bool {
		return results[i].CF > results[j].CF
	})

	if limit > len(results) {
		limit = len(results)
	}

	c.JSON(http.StatusOK, gin.H{"data": results[:limit]})
}

// Produk Unggulan
func GetFeaturedProducts(c *gin.Context) {
	limit := getLimit(c, 5, 50)

	var products []models.Product
	if err := config.DB.Find(&products).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil produk"})
		return
	}
	if len(products) == 0 {
		c.JSON(http.StatusOK, gin.H{"data": []ProductCFResult{}})
		return
	}

	results := make([]ProductCFResult, 0, len(products))

	for _, p := range products {
		ratingScore := services.Normalize(p.AvgRating, 5)
		reviewScore := services.Normalize(float64(p.TotalReview), 50)
		stockScore := services.Normalize(float64(p.Stok), 100)

		factors := []services.Factor{
			{Value: ratingScore, Weight: 0.5},
			{Value: reviewScore, Weight: 0.3},
			{Value: stockScore, Weight: 0.2},
		}

		cf := services.CombineCF(factors)

		results = append(results, ProductCFResult{
			ID:   p.ID,
			Nama: p.Nama,
			CF:   cf,
		})
	}

	sort.Slice(results, func(i, j int) bool {
		return results[i].CF > results[j].CF
	})

	if limit > len(results) {
		limit = len(results)
	}

	c.JSON(http.StatusOK, gin.H{"data": results[:limit]})
}

func maxProductReview(products []models.Product, fallback int) float64 {
	max := float64(fallback)
	for _, p := range products {
		if float64(p.TotalReview) > max {
			max = float64(p.TotalReview)
		}
	}
	if max <= 0 {
		return float64(fallback)
	}
	return max
}

func defaultEligibilityWeights() map[string]float64 {
	// untuk ProductQuality: warna, tekstur, aroma, ukuran, kerusakan, umur_simpan
	return map[string]float64{
		"warna":       0.18,
		"tekstur":     0.18,
		"aroma":       0.18,
		"ukuran":      0.14,
		"kerusakan":   0.16,
		"umur_simpan": 0.16,
	}
}

func GetProductsByCF(c *gin.Context) {
	if c.GetString("role") != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Akses admin saja"})
		return
	}

	type ProductCFDTO struct {
		ID         uint    `json:"id"`
		UserID     uint    `json:"user_id"`
		Nama       string  `json:"nama"`
		Kategori   string  `json:"kategori"`
		Harga      int     `json:"harga"`
		Stok       int     `json:"stok"`
		FotoProduk string  `json:"foto_produk"`

		CF         float64 `json:"cf"`
		KategoriCF string  `json:"kategori_cf"`
	}

	var rows []ProductCFDTO

	err := config.DB.Table("products").
		Select(`
			products.id,
			products.user_id,
			products.nama,
			products.kategori,
			products.harga,
			products.stok,
			products.foto_produk,
			product_eligibilities.cf,
			product_eligibilities.kategori as kategori_cf
		`).
		Joins("LEFT JOIN product_eligibilities ON product_eligibilities.product_id = products.id").
		Order("COALESCE(product_eligibilities.cf, 0) DESC").
		Scan(&rows).Error

	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil produk"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": rows})
}

