package dto

import (
	"time"
	"ecommerce-backend/models"
)

type OrderItemResponse struct {
	ProductID uint   `json:"product_id"`
	Product   string `json:"product"`
	Jumlah    int    `json:"jumlah"`
	Harga     int    `json:"harga"`
}

type BuyerDTO struct {
	ID         uint   `json:"id"`
	NamaLengkap string `json:"nama_lengkap"`
	NoTelepon  string `json:"no_telepon"`
	Alamat     string `json:"alamat"`
}

type ProductDTO struct {
	ID        uint   `json:"id"`
	Nama      string `json:"nama"`
	FotoProduk string `json:"foto_produk"`
	Harga     int    `json:"harga"`
}

type OrderItemDTO struct {
	ID        uint       `json:"id"`
	ProductID uint       `json:"product_id"`
	Qty       int        `json:"qty"`
	Price     int        `json:"price"`
	Product   *ProductDTO `json:"product,omitempty"`
}

type ShipmentDTO struct {
    ID     uint   `json:"id"`
    Kurir  string `json:"kurir"`
    Resi   string `json:"resi"`
    Status string `json:"status"`
}

type OrderResponse struct {
	ID            uint        `json:"id"`
	OrderNo       string      `json:"order_no"`
	Status        string      `json:"status"`
	PaymentStatus string      `json:"payment_status"`
	PaymentMethod string      `json:"payment_method"`
	Bank          string      `json:"bank"`

	AlamatKirim   string      `json:"alamat_kirim"`
	SubtotalHarga int         `json:"subtotal_harga"`
	Ongkir        int         `json:"ongkir"`
	TotalHarga    int         `json:"total_harga"`

	CreatedAt string `json:"created_at"`

	Buyer *BuyerDTO      `json:"buyer,omitempty"`
	Items []OrderItemDTO `json:"items"`
	Shipment *ShipmentDTO  `json:"shipment,omitempty"`
}



func ToOrderResponse(o models.Order) OrderResponse {
	items := make([]OrderItemDTO, 0, len(o.Items))

	for _, it := range o.Items {
		p := it.Product

		var pDTO *ProductDTO = nil
		if p.ID != 0 {
			pDTO = &ProductDTO{
				ID:         p.ID,
				Nama:       p.Nama,
				FotoProduk: p.FotoProduk,
				Harga:      p.Harga,
			}
		}

		items = append(items, OrderItemDTO{
			ID:        it.ID,
			ProductID: it.ProductID,
			Qty:       it.Jumlah,
			Price:     it.Harga,
			Product:   pDTO,
		})
	}

	// buyer dari preload User
	var buyer *BuyerDTO = nil
	if o.User.ID != 0 {
		alamat := o.User.Alamat
		if alamat == "" {
			alamat = o.AlamatKirim // fallback
		}

		buyer = &BuyerDTO{
			ID:          o.User.ID,
			NamaLengkap: o.User.NamaLengkap,
			NoTelepon:   o.User.NoTelepon,
			Alamat:      alamat,
		}
	} else if o.AlamatKirim != "" {
		// minimal alamat tampil walau user belum ke-preload
		buyer = &BuyerDTO{
			ID:          0,
			NamaLengkap: "",
			NoTelepon:   "",
			Alamat:      o.AlamatKirim,
		}
	}

	created := ""
	if !o.CreatedAt.IsZero() {
		created = o.CreatedAt.Format(time.RFC3339)
	}

	return OrderResponse{
		ID:            o.ID,
		OrderNo:       o.OrderNo,
		Status:        o.Status,
		PaymentStatus: o.PaymentStatus,
		PaymentMethod: o.PaymentMethod,
		Bank:          o.Bank,

		AlamatKirim:   o.AlamatKirim,
		SubtotalHarga: o.SubtotalHarga,
		Ongkir:        o.Ongkir,
		TotalHarga:    o.TotalHarga,

		CreatedAt: created,

		Buyer: buyer,
		Items: items,
	}
}
