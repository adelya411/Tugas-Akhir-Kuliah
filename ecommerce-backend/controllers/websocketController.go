package controllers

import (
	"net/http"
	"time"

	ws "ecommerce-backend/websocket"
	"github.com/gin-gonic/gin"
	gws "github.com/gorilla/websocket"
)

var upgrader = gws.Upgrader{
	CheckOrigin: func(r *http.Request) bool {
		return true
	},
}

func NotificationWS(c *gin.Context) {
	userID := c.GetUint("user_id")

	conn, err := upgrader.Upgrade(c.Writer, c.Request, nil)
	if err != nil {
		return
	}

	ws.RegisterClient(userID, conn)

	// cleanup saat disconnect
	for {
		if _, _, err := conn.ReadMessage(); err != nil {
			ws.RemoveClient(userID)
			conn.Close()
			break
		}
	}

	conn.SetPongHandler(func(string) error {
		_ = conn.SetReadDeadline(time.Now().Add(60 * time.Second))
		return nil
	})
	_ = conn.SetReadDeadline(time.Now().Add(60 * time.Second))

}
