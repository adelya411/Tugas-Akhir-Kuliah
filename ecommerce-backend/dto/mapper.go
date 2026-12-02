package dto

import "ecommerce-backend/models"

func ToShipmentResponse(sh models.Shipment, includeOrder bool) ShipmentResponse {
	res := ShipmentResponse{
		ID:        sh.ID,
		CreatedAt: sh.CreatedAt,
		OrderID:   sh.OrderID,
		Kurir:     sh.Kurir,
		Resi:      sh.Resi,
		Status:    sh.Status,
	}

	if includeOrder && sh.Order.ID != 0 {
		res.Order = &OrderMini{
			ID:          sh.Order.ID,
			UserID:      sh.Order.UserID,
			Status:      sh.Order.Status,
			TotalHarga:  sh.Order.TotalHarga,
			AlamatKirim: sh.Order.AlamatKirim,
		}
	}

	return res
}
