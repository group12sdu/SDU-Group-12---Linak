#ifndef REQUESTINITIALIZER_H
#define REQUESTINITIALIZER_H

#include <string>

extern "C" {
#include "./Network/example_http_client_util.h"
}

namespace software {
    void InitializeRequest(
        EXAMPLE_HTTP_REQUEST_T& request,
        std::string& url_storage,
        const std::string& name,
        const std::string& room
    );
}

#endif