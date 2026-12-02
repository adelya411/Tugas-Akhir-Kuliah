package controllers

import (
	"net/http"
	"strconv"

	"ecommerce-backend/services"

	"github.com/gin-gonic/gin"
)

func GetProductEligibility(c *gin.Context) {
	pid, err := strconv.Atoi(c.Param("id"))
	if err != nil || pid <= 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "product_id tidak valid"})
		return
	}

	elig, err := services.GetStoredEligibility(uint(pid))
	if err != nil {
		// kalau belum ada eligibility, ini 404 lebih cocok
		c.JSON(http.StatusNotFound, gin.H{"error": err.Error()})
		return
	}

	c.JSON(http.StatusOK, gin.H{"data": elig})
}
