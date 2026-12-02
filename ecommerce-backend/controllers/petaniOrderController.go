package controllers

import (
	"net/http"

	"ecommerce-backend/config"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
)

func GetOrdersForPetani(c *gin.Context) {
	petaniID := c.GetUint("user_id")

	var orders []models.Order

	err := config.DB.
		Joins("JOIN order_items oi ON oi.order_id = orders.id").
		Joins("JOIN products p ON p.id = oi.product_id").
		Where("p.user_id = ?", petaniID).
		Preload("Items").
		Preload("Items.Product").
		Order("orders.created_at DESC").
		Find(&orders).Error

	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil pesanan petani"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": orders})
}

func GetOrderDetailForPetani(c *gin.Context) {
	petaniID := c.GetUint("user_id")
	id := c.Param("id")

	var order models.Order

	err := config.DB.
		Joins("JOIN order_items oi ON oi.order_id = orders.id").
		Joins("JOIN products p ON p.id = oi.product_id").
		Where("orders.id = ? AND p.user_id = ?", id, petaniID).
		Preload("Items").
		Preload("Items.Product").
		First(&order).Error

	if err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Order tidak ditemukan"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": order})
}
