package dto

import "time"

type OrderMini struct {
	ID          uint   `json:"id"`
	UserID      uint   `json:"user_id"`
	Status      string `json:"status"`
	TotalHarga  int    `json:"total_harga"`
	AlamatKirim string `json:"alamat_kirim"`
}

type ShipmentResponse struct {
	ID        uint      `json:"id"`
	CreatedAt time.Time `json:"created_at"`
	OrderID   uint      `json:"order_id"`
	Kurir     string    `json:"kurir"`
	Resi      string    `json:"resi"`
	Status    string    `json:"status"`
	Order     *OrderMini `json:"order,omitempty"`
}
