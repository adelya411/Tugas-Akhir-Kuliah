package config

import (
	"log"
	"os"
)

var JWT_SECRET []byte

func LoadJWTSecret() {
	secret := os.Getenv("JWT_SECRET")
	if secret == "" {
		// boleh fallback untuk dev, tapi aku sarankan wajib isi
		log.Fatal("JWT_SECRET belum diset di ENV")
	}
	JWT_SECRET = []byte(secret)
}
