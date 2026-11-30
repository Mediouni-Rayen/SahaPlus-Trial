<?php
return [
 'GET home'=>['HomeController','index'],'GET book'=>['BookingController','index'],
 'POST book'=>['BookingController','book'],'POST cancel'=>['BookingController','cancel'],
 'GET booking/edit'=>['BookingController','edit'],'POST booking/update'=>['BookingController','update'],'POST booking/delete'=>['BookingController','delete'],
 'GET track'=>['BookingController','track'],'POST track'=>['BookingController','trackResult'],
 'GET login'=>['StockController','login'],'POST login'=>['StockController','doLogin'],'POST logout'=>['StockController','logout'],
 'GET admin'=>['StockController','index'],'POST stock/save'=>['StockController','save'],'POST stock/delete'=>['StockController','delete'],
 'GET admin/appointments'=>['AppointmentAdminController','index'],'POST admin/appointments/status'=>['AppointmentAdminController','status'],'POST admin/appointments/delete'=>['AppointmentAdminController','delete'],
 'GET admin/facilities'=>['FacilityAdminController','index'],'POST admin/facilities/save'=>['FacilityAdminController','save'],'POST admin/facilities/delete'=>['FacilityAdminController','delete'],
];
