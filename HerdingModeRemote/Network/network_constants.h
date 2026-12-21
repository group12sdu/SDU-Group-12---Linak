#ifndef NETWORK_CONSTANTS_H
#define NETWORK_CONSTANTS_H

#include <cstdint>

namespace network_constants{
    constexpr const char* HOST {"localhost"};
    constexpr std::uint16_t PORT {8001};
    constexpr std::uint32_t CONNECT_TIMEOUT_MS {30000};
}

#endif