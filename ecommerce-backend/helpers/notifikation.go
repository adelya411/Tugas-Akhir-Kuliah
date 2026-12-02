package helpers

import (
	"log"

	"ecommerce-backend/config"
	"ecommerce-backend/models"
	ws "ecommerce-backend/websocket"
)

type NotificationPayload struct {
	Type    string `json:"type"`
	Title   string `json:"title"`
	Message string `json:"message"`
}

// CreateNotification
// - simpan ke database
// - kirim real-time via websocket jika user online
func CreateNotification(userID uint, notifType, title, message string) {
	notification := models.Notification{
		UserID:  userID,
		Type: notifType,
		Title:  title,
		Message: message,
		IsRead: false,
	}

	// simpan ke DB
	if err := config.DB.Create(&notification).Error; err != nil {
		log.Println("❌ gagal simpan notifikasi:", err)
		return
	}

	// kirim real-time ke client (jika online)
	ws.SendToUser(userID, NotificationPayload{
		Type:    notifType,
		Title:   title,
		Message: message,
	})
}
