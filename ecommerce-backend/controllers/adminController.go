package controllers

import (
	"net/http"
	"strings"

	"ecommerce-backend/config"
	"ecommerce-backend/models"
	"ecommerce-backend/utils"

	"github.com/gin-gonic/gin"
)

type AdminRegisterRequest struct {
	NamaLengkap string `form:"nama_lengkap" binding:"required"`
	Username    string `form:"username" binding:"required"`
	Email       string `form:"email" binding:"required,email"`
	Password    string `form:"password" binding:"required"`
	NoTelepon   string `form:"no_telepon" binding:"required"`
}

type AdminLoginRequest struct {
	Username string `form:"username" binding:"required"`
	Password string `form:"password" binding:"required"`
}

// REGISTER ADMIN
func RegisterAdmin(c *gin.Context) {
	var req AdminRegisterRequest
	if err := c.ShouldBind(&req); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	req.Username = strings.TrimSpace(req.Username)
	req.Email = strings.ToLower(strings.TrimSpace(req.Email))
	req.NoTelepon = strings.TrimSpace(req.NoTelepon)

	hashed, err := utils.HashPassword(req.Password)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal hash password"})
		return
	}

	// cek duplikat
	var count int64
	config.DB.Model(&models.Admin{}).
		Where("username = ? OR email = ? OR no_telepon = ?", req.Username, req.Email, req.NoTelepon).
		Count(&count)

	if count > 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Username, email, atau nomor telepon sudah terdaftar"})
		return
	}

	admin := models.Admin{
		NamaLengkap: req.NamaLengkap,
		Username:    req.Username,
		Email:       req.Email,
		Password:    hashed,
		NoTelepon:   req.NoTelepon,
	}

	if err := config.DB.Create(&admin).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan data admin"})
		return
	}

	c.JSON(http.StatusCreated, gin.H{
		"message": "Admin berhasil dibuat",
		"data": gin.H{
			"id":          admin.ID,
			"nama_lengkap": admin.NamaLengkap,
			"username":    admin.Username,
			"email":       admin.Email,
			"no_telepon":  admin.NoTelepon,
		},
	})
}

// LOGIN ADMIN
func LoginAdmin(c *gin.Context) {
	var req AdminLoginRequest
	if err := c.ShouldBind(&req); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	var admin models.Admin
	if err := config.DB.Where("username = ?", req.Username).First(&admin).Error; err != nil {
		c.JSON(http.StatusUnauthorized, gin.H{"error": "Username atau password salah"})
		return
	}

	if !utils.CheckPasswordHash(req.Password, admin.Password) {
		c.JSON(http.StatusUnauthorized, gin.H{"error": "Username atau password salah"})
		return
	}

	token, err := utils.GenerateAdminToken(admin.ID)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal generate token"})
		return
	}

	c.JSON(http.StatusOK, gin.H{
		"message": "Login admin berhasil",
		"token":   token,
	})
}
