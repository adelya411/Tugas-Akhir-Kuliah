package config

import (
	"fmt"
	"log"
	"os"
	"time"

	"ecommerce-backend/models"

	"gorm.io/driver/mysql"
	"gorm.io/gorm"
	"gorm.io/gorm/logger"
)

var DB *gorm.DB

func ConnectDatabase() {
	username := getenv("DB_USER", "root")
	password := getenv("DB_PASSWORD", "")
	host := getenv("DB_HOST", "localhost")
	port := getenv("DB_PORT", "3306")
	dbname := getenv("DB_NAME", "e_commerce")

	// penting: parseTime + loc + charset
	dsn := fmt.Sprintf("%s:%s@tcp(%s:%s)/%s?charset=utf8mb4&parseTime=True&loc=Local",
		username, password, host, port, dbname,
	)

	db, err := gorm.Open(mysql.Open(dsn), &gorm.Config{
		Logger: logger.Default.LogMode(logger.Silent), // ganti Info kalau mau debug
	})
	if err != nil {
		log.Fatal("Gagal konek ke database:", err)
	}

	// set pool (agar stabil untuk production)
	sqlDB, err := db.DB()
	if err != nil {
		log.Fatal("Gagal ambil sql.DB:", err)
	}

	sqlDB.SetMaxOpenConns(getenvInt("DB_MAX_OPEN_CONNS", 25))
	sqlDB.SetMaxIdleConns(getenvInt("DB_MAX_IDLE_CONNS", 10))
	sqlDB.SetConnMaxLifetime(time.Minute * time.Duration(getenvInt("DB_CONN_MAX_LIFETIME_MIN", 30)))

	// ping
	if err := sqlDB.Ping(); err != nil {
		log.Fatal("Database ping gagal:", err)
	}

	DB = db

	// migrate
	if err := DB.AutoMigrate(
		&models.Admin{},
		&models.User{},
		&models.Store{},
		&models.Product{},
		&models.Order{},
		&models.OrderItem{},
		&models.Payment{},
		&models.Shipment{},
		&models.Notification{},
		&models.Review{},
		&models.ExpertWeight{},
		&models.ProductQuality{},
		&models.ProductEligibility{},
		&models.ProductCustomerQuality{},
	); err != nil {
		log.Fatal("Gagal migrate database:", err)
	}

	// ✅ seed setelah migrate
	SeedExpertWeights()

	fmt.Println("✅ Koneksi ke MySQL berhasil & migrasi selesai!")
}

func getenv(key, def string) string {
	v := os.Getenv(key)
	if v == "" {
		return def
	}
	return v
}

func getenvInt(key string, def int) int {
	v := os.Getenv(key)
	if v == "" {
		return def
	}
	var n int
	_, err := fmt.Sscanf(v, "%d", &n)
	if err != nil || n <= 0 {
		return def
	}
	return n
}
