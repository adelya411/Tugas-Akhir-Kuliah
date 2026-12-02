package controllers

import (
	"time"

	"ecommerce-backend/dto"
	"ecommerce-backend/models"
)

func mapOrderToDTO(o models.Order) dto.OrderResponse {
	items := make([]dto.OrderItemDTO, 0, len(o.Items))

	for _, it := range o.Items {
		p := it.Product

		var pDTO *dto.ProductDTO = nil
		if p.ID != 0 {
			pDTO = &dto.ProductDTO{
				ID:         p.ID,
				Nama:       p.Nama,
				FotoProduk: p.FotoProduk,
				Harga:      p.Harga,
			}
		}

		items = append(items, dto.OrderItemDTO{
			ID:        it.ID,
			ProductID: it.ProductID,
			Qty:       it.Jumlah,
			Price:     it.Harga,
			Product:   pDTO,
		})
	}

	// buyer
	var buyer *dto.BuyerDTO = nil
	if o.User.ID != 0 {
		buyer = &dto.BuyerDTO{
			ID:          o.User.ID,
			NamaLengkap: o.User.NamaLengkap,
			NoTelepon:   o.User.NoTelepon,
			Alamat:      o.User.Alamat,
		}
	}

	// created_at string RFC3339
	created := ""
	if !o.CreatedAt.IsZero() {
		created = o.CreatedAt.Format(time.RFC3339)
	}

	// ✅ shipment (resi + kurir)
	var ship *dto.ShipmentDTO = nil
	if o.Shipment != nil && o.Shipment.ID != 0 {
		ship = &dto.ShipmentDTO{
			ID:     o.Shipment.ID,
			Kurir:  o.Shipment.Kurir,
			Resi:   o.Shipment.Resi,
			Status: o.Shipment.Status,
		}
	}

	return dto.OrderResponse{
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

		Buyer:    buyer,
		Items:    items,
		Shipment: ship,
	}
}
