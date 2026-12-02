package controllers

import (
	"net/http"

	"ecommerce-backend/config"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
)

func GetRecommendationWeights(c *gin.Context) {
	var weights []models.ExpertWeight
	if err := config.DB.Where("context = ? AND is_active = ?", "recommendation", true).
		Order("factor asc").Find(&weights).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil bobot"})
		return
	}
	c.JSON(http.StatusOK, gin.H{"data": weights})
}

func UpdateRecommendationWeights(c *gin.Context) {
	var input struct {
		Rating  float64 `json:"rating" binding:"required"`
		Review  float64 `json:"review" binding:"required"`
		Kategori float64 `json:"kategori" binding:"required"`
		Harga   float64 `json:"harga" binding:"required"`
	}
	if err := c.ShouldBindJSON(&input); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	updates := map[string]float64{
		"rating":  input.Rating,
		"review":  input.Review,
		"kategori": input.Kategori,
		"harga":   input.Harga,
	}

	tx := config.DB.Begin()
	for factor, weight := range updates {
		if weight < 0 || weight > 1 {
			tx.Rollback()
			c.JSON(http.StatusBadRequest, gin.H{"error": "Bobot harus 0..1"})
			return
		}

		err := tx.Model(&models.ExpertWeight{}).
			Where("context = ? AND factor = ? AND is_active = ?", "recommendation", factor, true).
			Updates(map[string]any{"weight": weight}).Error
		if err != nil {
			tx.Rollback()
			c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update bobot"})
			return
		}
	}

	if err := tx.Commit().Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan perubahan"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"message": "Bobot rekomendasi berhasil diupdate"})
}
