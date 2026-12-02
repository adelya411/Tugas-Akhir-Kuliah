package websocket

import (
	"sync"
	"time"

	"github.com/gorilla/websocket"
)

type Client struct {
	UserID uint
	Conn   *websocket.Conn
	mu     sync.Mutex // ✅ lock khusus untuk write
}

var (
	clients = make(map[uint]*Client)
	mu      sync.RWMutex // ✅ RWMutex biar lebih ringan
)

// RegisterClient: simpan client baru, dan tutup koneksi lama bila ada
func RegisterClient(userID uint, conn *websocket.Conn) {
	mu.Lock()
	defer mu.Unlock()

	// kalau user sudah punya koneksi lama, tutup dulu
	if old, ok := clients[userID]; ok && old.Conn != nil {
		_ = old.Conn.Close()
	}

	clients[userID] = &Client{
		UserID: userID,
		Conn:   conn,
	}

	// opsional: basic safety
	conn.SetReadLimit(1024)
	_ = conn.SetReadDeadline(time.Time{}) // no deadline by default
}

// RemoveClient: hapus & tutup conn
func RemoveClient(userID uint) {
	mu.Lock()
	defer mu.Unlock()

	if c, ok := clients[userID]; ok {
		if c.Conn != nil {
			_ = c.Conn.Close()
		}
		delete(clients, userID)
	}
}

// SendToUser: kirim data JSON aman (handle error + avoid concurrent write)
func SendToUser(userID uint, data any) bool {
	// ambil client tanpa lock panjang
	mu.RLock()
	client, ok := clients[userID]
	mu.RUnlock()

	if !ok || client == nil || client.Conn == nil {
		return false
	}

	// ✅ lock write per client
	client.mu.Lock()
	err := client.Conn.WriteJSON(data)
	client.mu.Unlock()

	// kalau gagal, bersihkan client biar tidak bocor
	if err != nil {
		RemoveClient(userID)
		return false
	}

	return true
}
