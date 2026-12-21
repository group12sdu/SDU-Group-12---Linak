#include <string>
extern "C"{
#include "./Network/example_http_client_util.h"
}

#include "RequestInitializer.h"
namespace sw = software;
#include "./Network/network_constants.h"
namespace nwc = network_constants;

void sw::InitializeRequest(
    EXAMPLE_HTTP_REQUEST_T& request,
    std::string& url_storage,
    const std::string& name,
    const std::string& room
) {
    request.hostname = nwc::HOST;
    request.port = nwc::PORT;

    url_storage = "/api/rooms/preset?room_id=" + room + "&preset=" + name;

    request.url = url_storage.c_str();
}