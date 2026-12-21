#ifndef WIFI_MODULE_H
#define WIFI_MODULE_H

extern "C"{
#include "example_http_client_util.h"
}

namespace network{
    class WifiModule{
        public:
            WifiModule();
            ~WifiModule() = default;
            bool CheckConnection() const;
            bool Connect() const;
            bool SendRequest(EXAMPLE_HTTP_REQUEST_T& request) const;
    };
}

#endif