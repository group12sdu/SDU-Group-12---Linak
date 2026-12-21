#ifndef WIFI_MODULE_H
#define WIFI_MODULE_H

extern "C"{
#include "example_http_client_util.h"
}

namespace network{
    class WifiModule{
        private:
            const char* SSID;
            const char* PASSWORD;
        public:
            WifiModule(char* ssid, char* password);
            ~WifiModule() = default;
            bool CheckConnection() const;
            bool Connect() const;
            bool SendRequest(EXAMPLE_HTTP_REQUEST_T& request) const;
    };
}

#endif