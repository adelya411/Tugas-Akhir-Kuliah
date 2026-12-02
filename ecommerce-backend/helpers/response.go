package helpers

import "github.com/gin-gonic/gin"

func OK(c *gin.Context, data any, message ...string) {
	res := gin.H{"data": data}
	if len(message) > 0 {
		res["message"] = message[0]
	}
	c.JSON(200, res)
}

func Created(c *gin.Context, data any, message ...string) {
	res := gin.H{"data": data}
	if len(message) > 0 {
		res["message"] = message[0]
	}
	c.JSON(201, res)
}

func BadRequest(c *gin.Context, msg string) {
	c.JSON(400, gin.H{"error": msg})
}

func Unauthorized(c *gin.Context, msg string) { 
	c.JSON(401, gin.H{"error": msg}) 
}

func Forbidden(c *gin.Context, msg string) {
	c.JSON(403, gin.H{"error": msg})
}

func NotFound(c *gin.Context, msg string) {
	c.JSON(404, gin.H{"error": msg})
}

func ServerError(c *gin.Context, msg string) {
	c.JSON(500, gin.H{"error": msg})
}
