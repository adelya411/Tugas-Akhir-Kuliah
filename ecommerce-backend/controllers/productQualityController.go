package controllers

import (
	"fmt"
	"net/http"
	"strconv"

	"ecommerce-backend/models"
	"ecommerce-backend/services"

	"github.com/gin-gonic/gin"
)

type QualityInput struct {
	Warna      string `json:"warna" binding:"required"`
	Tekstur    string `json:"tekstur" binding:"required"`
	Aroma      string `json:"aroma" binding:"required"`
	Ukuran     string `json:"ukuran" binding:"required"`
	Kerusakan  string `json:"kerusakan" binding:"required"`
	UmurSimpan string `json:"umur_simpan" binding:"required"`
}

func parseCertainty(field, label string) (float64, error) {
	v, err := services.CertaintyValue(label)
	if err != nil {
		return 0, fmt.Errorf("%s: %w", field, err)
	}
	return v, nil
}

func UpsertProductQuality(c *gin.Context) {
	pid, err := strconv.Atoi(c.Param("id"))
	if err != nil || pid <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "product_id tidak valid"})
		return
	}

	var in QualityInput
	if err := c.ShouldBindJSON(&in); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": err.Error()})
		return
	}

	warna, err := parseCertainty("warna", in.Warna)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": err.Error()})
		return
	}
	tekstur, err := parseCertainty("tekstur", in.Tekstur)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": err.Error()})
		return
	}
	aroma, err := parseCertainty("aroma", in.Aroma)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": err.Error()})
		return
	}
	ukuran, err := parseCertainty("ukuran", in.Ukuran)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": err.Error()})
		return
	}
	kerusakan, err := parseCertainty("kerusakan", in.Kerusakan)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": err.Error()})
		return
	}
	umur, err := parseCertainty("umur_simpan", in.UmurSimpan)
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": err.Error()})
		return
	}

	q := models.ProductQuality{
		ProductID:   uint(pid),
		Warna:      warna,
		Tekstur:    tekstur,
		Aroma:      aroma,
		Ukuran:     ukuran,
		Kerusakan:  kerusakan,
		UmurSimpan: umur,
	}

	res, err := services.UpsertQualityWithEligibilityGate(uint(pid), q)
	if err != nil {
		code := services.ErrorStatus(err, http.StatusBadRequest)
		c.JSON(code, gin.H{"error": err.Error()})
		return
	}

	c.JSON(http.StatusOK, gin.H{
		"cf":       res.CF,
		"kategori": res.Kategori,
		"details":  res.Details,
	})
}
