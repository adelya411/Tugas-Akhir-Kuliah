package controllers

import (
	"net/http"

	"ecommerce-backend/services"

	"github.com/gin-gonic/gin"
)

type ShippingCostRequest struct {
	Origin      string `form:"origin" json:"origin"`
	Destination string `form:"destination" json:"destination"`
	Weight      int    `form:"weight" json:"weight"`   // Gram
	Courier     string `form:"courier" json:"courier"` // jne, pos, tiki
}

// CalculateShippingCost menghitung estimasi ongkos kirim berdasarkan kurir dan berat
// POST /shipping/cost
func CalculateShippingCost(c *gin.Context) {
	var req ShippingCostRequest
	if err := c.ShouldBind(&req); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Format request tidak valid: " + err.Error()})
		return
	}

	// Default origin: Agam / Bukittinggi / Padang Sumatera Barat (asal petani MAMI)
	if req.Origin == "" {
		req.Origin = "399"
	}
	if req.Destination == "" {
		req.Destination = "152"
	}
	if req.Weight <= 0 {
		req.Weight = 1000
	}
	if req.Courier == "" {
		req.Courier = "jne"
	}

	options, err := services.CalculateShippingCost(req.Origin, req.Destination, req.Weight, req.Courier)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menghitung ongkos kirim: " + err.Error()})
		return
	}

	c.JSON(http.StatusOK, gin.H{
		"message": "Ongkos kirim berhasil dihitung",
		"data":    options,
	})
}
