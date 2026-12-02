package routes

import (
	"ecommerce-backend/controllers"
	"ecommerce-backend/middleware"

	"github.com/gin-gonic/gin"
)

func SetupRoutes() *gin.Engine {
	r := gin.Default()

	// CORS Middleware untuk browser & mobile client
	r.Use(middleware.CORSMiddleware())

	// health check
	r.GET("/", func(c *gin.Context) {
		c.JSON(200, gin.H{"message": "API is running"})
	})

	// ADMIN AUTH (PUBLIC)
	adminAuth := r.Group("/admin/auth")
	{
		adminAuth.POST("/register", controllers.RegisterAdmin)
		adminAuth.POST("/login", controllers.LoginAdmin)
	}

	// USER AUTH
	auth := r.Group("/auth")
	{
		auth.POST("/register", controllers.RegisterUser)
		auth.POST("/login", controllers.LoginUser)

		auth.Use(middleware.AuthMiddleware())
		{
			auth.GET("/profile", controllers.GetProfile)
			auth.PUT("/profile", controllers.UpdateProfile)
			auth.DELETE("/profile", controllers.DeleteAccount)
		}
	}
	
	// PUBLIC (pelanggan bisa lihat toko)
	stores := r.Group("/stores")
	{
		stores.GET("", controllers.ListStoresPublic)     // GET /stores
		stores.GET("/:id", controllers.GetStorePublic)   // GET /stores/:id
	}

	// PRIVATE (hanya petani, butuh JWT)
	storePrivate := r.Group("/stores")
	storePrivate.Use(middleware.AuthMiddleware(), middleware.OnlyPetani())
	{
		storePrivate.GET("/me", controllers.GetMyStore)     // GET /stores/me
		storePrivate.POST("/me", controllers.CreateMyStore) // POST /stores/me
		storePrivate.PUT("/me", controllers.UpdateMyStore)  // PUT /stores/me
	}
	// PRODUCTS (PUBLIC)
	products := r.Group("/products")
	{
		products.GET("", controllers.GetProducts)
		products.GET("/:id", controllers.GetProductByID)
		products.GET("/:id/reviews", controllers.GetReviewsByProduct)
	}

	// PETANI (AUTH + ONLY PETANI)
	petani := r.Group("/petani")
	petani.Use(middleware.AuthMiddleware(), middleware.OnlyPetani())
	{
		// product CRUD 
		petani.POST("/products", controllers.CreateProduct)
		petani.PUT("/products/:id", controllers.UpdateProduct)
		petani.DELETE("/products/:id", controllers.DeleteProduct)

		// input/update kualitas produk (evidence eligibility)
		petani.PUT("/products/:id/quality", controllers.UpsertProductQuality)

		// petani update status order
		petani.GET("/orders", controllers.GetOrdersForPetani)
		petani.GET("/orders/:id", controllers.GetOrderDetailForPetani)

		petani.PUT("/orders/:id/status", controllers.UpdateOrderByPetani)

		// petani melihat produk mereka sendiri
		petani.GET("/products", controllers.GetMyProducts)     
    	petani.GET("/products/:id", controllers.GetMyProductByID)
	}

	// ORDERS (AUTH REQUIRED)
	orders := r.Group("/orders")
	orders.Use(middleware.AuthMiddleware())
	{
		orders.POST("", controllers.CreateOrder)
		orders.GET("/my", controllers.GetMyOrders)
		orders.GET("/:id", controllers.GetOrderDetail)
		orders.GET("", controllers.GetAllOrders)
		orders.PUT("/:id/status", controllers.UpdateOrderStatus)
		//orders.PUT("/:id/petani/status", controllers.UpdateOrderByPetani)
		orders.PUT("/:id/cancel", controllers.CancelOrder)
	}


	// PAYMENTS (PUBLIC WEBHOOK)
	r.POST("/payments/midtrans/notification", controllers.MidtransNotificationHandler)

	// PAYMENTS (AUTH REQUIRED)
	payments := r.Group("/payments")
	payments.Use(middleware.AuthMiddleware())
	{
		payments.POST("", controllers.CreatePayment)
		payments.GET("/:id", controllers.GetPaymentDetail)
		payments.POST("/:id/proof", controllers.UploadPaymentProof)
		payments.POST("/:id/snap", controllers.GenerateSnapToken)
		//payments.PUT("/:id/verify", controllers.VerifyPayment)
		payments.PUT("/:id/cancel", controllers.CancelPayment)
	}

	// SHIPPING COST (PUBLIC / DINAMIS RAJAONGKIR)
	r.POST("/shipping/cost", controllers.CalculateShippingCost)

	// SHIPMENTS (AUTH REQUIRED)
	shipments := r.Group("/shipments")
	shipments.Use(middleware.AuthMiddleware())
	{
		shipments.GET("/order/:order_id", controllers.GetShipmentByOrder)
		shipments.GET("/my", controllers.GetMyShipmentHistory)
		shipments.GET("/:id", controllers.GetShipmentDetail)
	}

	// NOTIFICATIONS (AUTH REQUIRED) + WEBSOCKET
	notifications := r.Group("/notifications")
	notifications.Use(middleware.AuthMiddleware())
	{
		notifications.GET("/my", controllers.GetMyNotifications)
		notifications.PUT("/:id/read", controllers.MarkNotificationAsRead)
	}

	r.GET("/ws/notifications", middleware.AuthMiddleware(), controllers.NotificationWS)

	// REVIEWS (AUTH REQUIRED)
	reviews := r.Group("/reviews")
	reviews.Use(middleware.AuthMiddleware())
	{
		reviews.POST("", controllers.CreateReview)
		reviews.PUT("/:id", controllers.UpdateReview)
		reviews.DELETE("/:id", controllers.DeleteReview)
	}

	// CF (PUBLIC)
	cf := r.Group("/cf")
	{
		cf.GET("/recommendations", controllers.GetProductRecommendations)      // ?kategori=&limit=
		cf.GET("/featured", controllers.GetFeaturedProducts)                   // ?limit=
		cf.GET("/eligibility/products/:id", controllers.GetProductEligibility)
	}

	// ADMIN (AUTH REQUIRED)
	admin := r.Group("/admin")
	admin.Use(middleware.AuthMiddleware(), middleware.OnlyAdmin())
	{
		admin.GET("/users", controllers.GetAllUsers)

		// payments
		 admin.GET("/payments", controllers.GetAllPayments)
		admin.PUT("/payments/:id/verify", controllers.VerifyPayment)

		// shipments
		admin.POST("/shipments", controllers.CreateShipment)
		admin.PUT("/shipments/:id/status", controllers.UpdateShipmentStatus)
		admin.GET("/shipments", controllers.GetAllShipments)

		// orders
		admin.PUT("/orders/:id/status", controllers.UpdateOrderStatus)

		// analytics
		admin.GET("/ranking/petani", controllers.GetPetaniRanking)
		
		//admin.POST("/products/:id/eligibility/recalculate", controllers.RecalculateEligibilityOne)

		admin.GET("/products/cf", controllers.GetProductsByCF)

	}

	return r
}
