package controllers

import (
	"net/http"
	"strconv"

	"ecommerce-backend/config"
	"ecommerce-backend/models"

	"github.com/gin-gonic/gin"
)

// GET MY NOTIFICATIONS
func GetMyNotifications(c *gin.Context) {
	userID := c.GetUint("user_id")

	var notifs []models.Notification
	if err := config.DB.
		Where("user_id = ?", userID).
		Order("created_at desc").
		Find(&notifs).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil notifikasi"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": notifs})
}

// MARK NOTIFICATION AS READ
func MarkNotificationAsRead(c *gin.Context) {
	userID := c.GetUint("user_id")

	id, err := strconv.Atoi(c.Param("id"))
	if err != nil || id <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "notification_id tidak valid"})
		return
	}

	var notif models.Notification
	if err := config.DB.First(&notif, uint(id)).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "Notifikasi tidak ditemukan"})
		return
	}

	if notif.UserID != userID {
		c.JSON(http.StatusForbidden, gin.H{"error": "Tidak boleh mengubah notifikasi orang lain"})
		return
	}

	if err := config.DB.Model(&notif).Update("is_read", true).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal update notifikasi"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"message": "Notifikasi ditandai sudah dibaca"})
}
