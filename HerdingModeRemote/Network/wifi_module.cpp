#include <iostream>
#include "pico/cyw43_arch.h"
#include "lwip/altcp_tls.h"
extern "C"{
#include "example_http_client_util.h"
}

#include "wifi_module.h"
#include "network_constants.h"
namespace nwc = network_constants;

#ifndef WIFI_SSID
#define WIFI_SSID "-"
#endif

#ifndef WIFI_PASSWORD
#define WIFI_PASSWORD "-"
#endif

network::WifiModule::WifiModule()
{
    if(cyw43_arch_init()){std::cout << "wifi module failed, tought luck\n"; return;}
    cyw43_arch_enable_sta_mode();
}

bool network::WifiModule::CheckConnection() const{ //returns ture if the wifimodule is connected to a network
    if(cyw43_wifi_link_status(&cyw43_state, CYW43_ITF_STA) != CYW43_LINK_JOIN){return false;}
    return true;
}

bool network::WifiModule::Connect() const{ //returns true if connection is successful
    if(CheckConnection()){return true;}
    if(cyw43_arch_wifi_connect_timeout_ms(WIFI_SSID, WIFI_PASSWORD, CYW43_AUTH_WPA2_AES_PSK, nwc::CONNECT_TIMEOUT_MS))
    {return false;}
    return true;
}

bool network::WifiModule::SendRequest(EXAMPLE_HTTP_REQUEST_T& request) const{
    const int result {http_client_request_sync(cyw43_arch_async_context(), &request)};
    altcp_tls_free_config(request.tls_config);
    if (result == 0){return true;}
    return false;
}