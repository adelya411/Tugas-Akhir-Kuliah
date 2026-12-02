package services_test

import (
	"crypto/sha512"
	"encoding/hex"
	"os"
	"testing"

	"ecommerce-backend/services"
)

func TestVerifyMidtransSignature(t *testing.T) {
	serverKey := "SB-Mid-server-TEST123456"
	os.Setenv("MIDTRANS_SERVER_KEY", serverKey)
	defer os.Unsetenv("MIDTRANS_SERVER_KEY")

	orderID := "ORDER-1001-20261014"
	statusCode := "200"
	grossAmount := "150000.00"

	// Hitung expected signature
	raw := orderID + statusCode + grossAmount + serverKey
	hash := sha512.Sum512([]byte(raw))
	validSignature := hex.EncodeToString(hash[:])

	// 1. Signature Valid
	if !services.VerifyMidtransSignature(orderID, statusCode, grossAmount, validSignature) {
		t.Error("VerifyMidtransSignature() should return true for valid signature")
	}

	// 2. Signature Invalid (tampered amount)
	if services.VerifyMidtransSignature(orderID, statusCode, "999999.00", validSignature) {
		t.Error("VerifyMidtransSignature() should return false for tampered gross amount")
	}

	// 3. Signature Invalid (random string)
	if services.VerifyMidtransSignature(orderID, statusCode, grossAmount, "invalid_random_hash_123") {
		t.Error("VerifyMidtransSignature() should return false for invalid signature key")
	}
}
