package main

import (
	"log"
	"os"

	"ecommerce-backend/config"
	"ecommerce-backend/routes"

	"github.com/gin-gonic/gin"
	"github.com/joho/godotenv"
)

func main() {
	// ✅ Load .env paling awal
	if err := godotenv.Load(); err != nil {
		log.Println("⚠️  .env not loaded (will use OS env):", err)
	}

	// Mode Gin
	mode := os.Getenv("GIN_MODE")
	if mode == "" {
		mode = gin.DebugMode
	}
	gin.SetMode(mode)

	// ✅ sekarang ENV sudah kebaca
	config.LoadJWTSecret()
	config.ConnectDatabase()

	r := routes.SetupRoutes()
	r.Static("/uploads", "./uploads")

	if err := r.SetTrustedProxies([]string{"127.0.0.1"}); err != nil {
		log.Fatalf("Failed to set trusted proxies: %v", err)
	}

	port := os.Getenv("PORT")
	if port == "" {
		port = "8084"
	}

	log.Printf("✅ Server running on :%s (mode=%s)\n", port, gin.Mode())
	if err := r.Run(":" + port); err != nil {
		log.Fatalf("Failed to run server: %v", err)
	}
}
