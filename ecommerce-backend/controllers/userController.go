package controllers

import (
	"net/http"
	"strings"

	"ecommerce-backend/config"
	"ecommerce-backend/models"
	"ecommerce-backend/utils"

	"github.com/gin-gonic/gin"
	"github.com/gin-gonic/gin/binding"
)

type UserRegisterRequest struct {
	NamaLengkap   string `form:"nama_lengkap" binding:"required"`
	Username      string `form:"username" binding:"required"`
	Email         string `form:"email" binding:"required,email"`
	Password      string `form:"password" binding:"required"`
	JenisPengguna string `form:"jenis_pengguna" binding:"required"` // Petani / Pelanggan
	NoTelepon     string `form:"no_telepon" binding:"required"`
	Alamat        string `form:"alamat" binding:"required"`
}

type UserLoginRequest struct {
	Username string `form:"username" binding:"required"`
	Password string `form:"password" binding:"required"`
}

type UserUpdateRequest struct {
	NamaLengkap string `form:"nama_lengkap"`
	Username    string `form:"username"`
	Email       string `form:"email"`
	Password    string `form:"password"`
	NoTelepon   string `form:"no_telepon"`
	Alamat      string `form:"alamat"`
	JenisKelamin string `form:"jenis_kelamin"`

}

func RegisterUser(c *gin.Context) {
	var req UserRegisterRequest
	if err := c.ShouldBind(&req); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	req.Username = strings.TrimSpace(req.Username)
	req.Email = strings.ToLower(strings.TrimSpace(req.Email))
	req.NoTelepon = strings.TrimSpace(req.NoTelepon)
	req.JenisPengguna = strings.TrimSpace(req.JenisPengguna)

	// ✅ validasi role user
	if req.JenisPengguna != "Petani" && req.JenisPengguna != "Pelanggan" {
		c.JSON(http.StatusBadRequest, gin.H{"error": "jenis_pengguna harus Petani atau Pelanggan"})
		return
	}

	hashed, err := utils.HashPassword(req.Password)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal hash password"})
		return
	}

	// cek duplikat
	var count int64
	config.DB.Model(&models.User{}).
		Where("username = ? OR email = ? OR no_telepon = ?", req.Username, req.Email, req.NoTelepon).
		Count(&count)

	if count > 0 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Username, email, atau nomor telepon sudah terdaftar"})
		return
	}

	user := models.User{
		NamaLengkap:   req.NamaLengkap,
		Username:      req.Username,
		Email:         req.Email,
		Password:      hashed,
		JenisPengguna: req.JenisPengguna,
		NoTelepon:     req.NoTelepon,
		Alamat:        req.Alamat,
	}

	if err := config.DB.Create(&user).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menyimpan user"})
		return
	}

	c.JSON(http.StatusCreated, gin.H{
		"message": "User berhasil dibuat",
		"data": gin.H{
			"id":            user.ID,
			"nama_lengkap":  user.NamaLengkap,
			"username":      user.Username,
			"email":         user.Email,
			"jenis_pengguna": user.JenisPengguna,
			"no_telepon":    user.NoTelepon,
			"alamat":        user.Alamat,
		},
	})
}

func LoginUser(c *gin.Context) {
	var req UserLoginRequest
	if err := c.ShouldBind(&req); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	var user models.User
	if err := config.DB.Where("username = ?", req.Username).First(&user).Error; err != nil {
		c.JSON(http.StatusUnauthorized, gin.H{"error": "Username atau password salah"})
		return
	}

	if !utils.CheckPasswordHash(req.Password, user.Password) {
		c.JSON(http.StatusUnauthorized, gin.H{"error": "Username atau password salah"})
		return
	}

	token, err := utils.GenerateToken(user.ID, user.JenisPengguna)
	if err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal membuat token"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"message": "Login berhasil", "token": token})
}

func GetProfile(c *gin.Context) {
	userID := c.GetUint("user_id")

	var user models.User
	if err := config.DB.First(&user, userID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "User tidak ditemukan"})
		return
	}

	user.Password = ""
	c.JSON(http.StatusOK, gin.H{"data": user})
}

func UpdateProfile(c *gin.Context) {
	userID := c.GetUint("user_id")

	var user models.User
	if err := config.DB.First(&user, userID).Error; err != nil {
		c.JSON(http.StatusNotFound, gin.H{"error": "User tidak ditemukan"})
		return
	}

	// var req UserUpdateRequest
	// if err := c.ShouldBind(&req); err != nil {
	// 	c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
	// 	return
	// }
	var req UserUpdateRequest
	if err := c.ShouldBindWith(&req, binding.Form); err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Data tidak valid"})
		return
	}

	// ✅ cek duplikat hanya kalau field diisi
	if req.Username != "" || req.Email != "" {
		var count int64
		q := config.DB.Model(&models.User{}).Where("id != ?", userID)

		if req.Username != "" && req.Email != "" {
			q = q.Where("username = ? OR email = ?", req.Username, strings.ToLower(req.Email))
		} else if req.Username != "" {
			q = q.Where("username = ?", req.Username)
		} else if req.Email != "" {
			q = q.Where("email = ?", strings.ToLower(req.Email))
		}

		q.Count(&count)
		if count > 0 {
			c.JSON(http.StatusBadRequest, gin.H{"error": "Username atau email sudah digunakan"})
			return
		}
	}

	// apply update
	if req.NamaLengkap != "" {
		user.NamaLengkap = strings.TrimSpace(req.NamaLengkap)
	}
	if req.Username != "" {
		user.Username = strings.TrimSpace(req.Username)
	}
	if req.Email != "" {
		user.Email = strings.ToLower(strings.TrimSpace(req.Email))
	}
	if req.NoTelepon != "" {
		user.NoTelepon = strings.TrimSpace(req.NoTelepon)
	}
	if req.Alamat != "" {
		user.Alamat = strings.TrimSpace(req.Alamat)
	}
	// ✅ Jenis kelamin: validasi lalu simpan
	if req.JenisKelamin != "" {
		v := strings.TrimSpace(req.JenisKelamin)

		if !isValidGender(v) {
			c.JSON(http.StatusBadRequest, gin.H{"error": "jenis_kelamin tidak valid"})
			return
		}

		user.JenisKelamin = v
	}

	if req.Password != "" {
		hashed, err := utils.HashPassword(req.Password)
		if err != nil {
			c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal hash password"})
			return
		}
		user.Password = hashed
	}

	if err := config.DB.Save(&user).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{
			"error":   "Gagal update profil",
			"details": err.Error(), // ✅ biar ketahuan penyebabnya
		})
		return
	}

	user.Password = ""
	c.JSON(http.StatusOK, gin.H{"message": "Profile berhasil diperbarui", "data": user})
}

func isValidGender(v string) bool {
	switch v {
	case "Laki-laki", "Perempuan", "Lainnya":
		return true
	default:
		return false
	}
}


func DeleteAccount(c *gin.Context) {
	userID := c.GetUint("user_id")
	if err := config.DB.Delete(&models.User{}, userID).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal menghapus akun"})
		return
	}

	c.JSON(http.StatusOK, gin.H{"message": "Akun berhasil dihapus"})
}

func GetAllUsers(c *gin.Context) {
	role := c.GetString("role")
	if role != "Admin" {
		c.JSON(http.StatusForbidden, gin.H{"error": "Akses admin saja"})
		return
	}

	var users []models.User
	if err := config.DB.Order("created_at desc").Find(&users).Error; err != nil {
		c.JSON(http.StatusInternalServerError, gin.H{"error": "Gagal mengambil users"})
		return
	}

	for i := range users {
		users[i].Password = ""
	}

	c.JSON(http.StatusOK, gin.H{"data": users})
}
